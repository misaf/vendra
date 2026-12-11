<?php

declare(strict_types=1);

namespace Misaf\VendraOrderApi\State;

use ApiPlatform\Laravel\ApiResource\ValidationError;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Misaf\VendraAddress\Models\Address;
use Misaf\VendraApi\State\Concerns\NormalizesResourceValues;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraCart\Models\CartItem;
use Misaf\VendraDelivery\Actions\ScheduleDeliveryAction;
use Misaf\VendraDelivery\Data\DeliveryQuote;
use Misaf\VendraDelivery\Models\DeliverySlot;
use Misaf\VendraDelivery\Support\DeliverySchedule;
use Misaf\VendraDelivery\Support\DeliveryZoneMatcher;
use Misaf\VendraOrder\Actions\PlaceOrderAction;
use Misaf\VendraOrder\Data\OrderLineDraft;
use Misaf\VendraOrder\Models\Order;
use Misaf\VendraOrderApi\ApiResource\CheckoutResource;
use Misaf\VendraOrderApi\ApiResource\OrderResource;
use Misaf\VendraProduct\Actions\DeductProductStockAction;
use Misaf\VendraProduct\Data\ProductPurchaseRequest;
use Misaf\VendraProduct\Enums\ProductPurchaseRefusalEnum;
use Misaf\VendraProduct\Exceptions\InsufficientProductStockException;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraProduct\Services\ProductPurchaseQuoter;
use Misaf\VendraSupport\Contracts\TenantResolver;
use Misaf\VendraTransaction\Models\TransactionGateway;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Prices and delivery fees come from the catalog and delivery bands, never the
 * client. Addresses that need a manual quote are refused. Stock is taken in
 * the same transaction, so the last unit cannot be sold twice.
 *
 * @implements ProcessorInterface<CheckoutResource, OrderResource>
 */
final readonly class PlaceOrderProcessor implements ProcessorInterface
{
    use NormalizesResourceValues;

    public function __construct(
        private PlaceOrderAction $placeOrder,
        private ScheduleDeliveryAction $scheduleDelivery,
        private DeliveryZoneMatcher $zoneMatcher,
        private DeliverySchedule $deliverySchedule,
        private OrderMapper $orderMapper,
        private ProductPurchaseQuoter $productPurchaseQuoter,
        private DeductProductStockAction $deductProductStock,
        private TenantResolver $tenantResolver,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrderResource
    {
        $user = Auth::user();

        if (! $user instanceof Model) {
            $this->reject('cartToken', __('vendra-order-api::messages.cart_not_found'));
        }

        $request = Arr::get($context, 'request', null);
        $key = $request instanceof Request ? $this->checkoutKey($request, $user) : null;

        return DB::transaction(function () use ($data, $user, $key): OrderResource {
            if ($key !== null) {
                $payload = array_filter(get_object_vars($data), static fn (mixed $value): bool => $value !== null);
                ksort($payload);
                $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
                $requests = DB::table('checkout_requests');

                // Claim the key before touching the cart so concurrent requests serialize even across carts.
                $requests->upsert(
                    ['key_hash' => $key, 'payload_hash' => $payloadHash],
                    ['key_hash'],
                    ['key_hash'],
                );

                $previous = $requests->where('key_hash', $key)->lockForUpdate()->firstOrFail();

                if ($previous->payload_hash !== $payloadHash) {
                    throw new ConflictHttpException(__('vendra-order-api::messages.idempotency_key_conflict'));
                }

                if ($previous->order_id !== null) {
                    $order = Order::withTrashed()
                        ->whereMorphedTo('customer', $user)
                        ->whereKey($previous->order_id)
                        ->with('lines')
                        ->firstOrFail();

                    return $this->orderMapper->map($order);
                }
            }

            $cart = $this->resolveCart($data->cartToken, $user);
            $currencyCode = mb_strtoupper($data->currencyCode ?? ProductPrice::defaultCurrencyCode());
            $quote = $this->resolveDeliveryQuote($data, $currencyCode);

            $slot = $quote instanceof DeliveryQuote ? $this->resolveSlot($data->deliverySlotId) : null;
            $address = $quote instanceof DeliveryQuote ? $this->resolveAddress($data->addressId, $user) : null;

            if ($quote instanceof DeliveryQuote && $data->deliveryDate !== null && ! $this->deliverySchedule->isBookable($data->deliveryDate)) {
                $this->reject('deliveryDate', __('vendra-order-api::messages.delivery_date_unavailable'));
            }

            $lines = $this->resolveLines($cart, $currencyCode);

            $this->deductStock($lines);

            $order = $this->placeOrder->execute(
                cart: $cart,
                currencyCode: $currencyCode,
                lines: $lines,
                customer: $user,
                deliveryAmount: $quote instanceof DeliveryQuote ? $quote->feeAmount : 0,
                cardMessage: $data->cardMessage,
                transactionGateway: $this->resolveGateway($data->gateway),
                paymentReference: $data->paymentReference,
                stockDeducted: true,
            );

            if ($quote instanceof DeliveryQuote) {
                $this->scheduleDelivery->execute(
                    order: $order,
                    quote: $quote,
                    scheduledFor: $data->deliveryDate,
                    slot: $slot,
                    address: $address,
                    recipientName: $data->recipientName,
                    latitude: $data->latitude,
                    longitude: $data->longitude,
                );
            }

            if ($key !== null) {
                DB::table('checkout_requests')->where('key_hash', $key)->update(['order_id' => $order->id]);
            }

            return $this->orderMapper->map($order->load('lines'));
        }, attempts: 3);
    }

    private function checkoutKey(Request $request, Model $user): ?string
    {
        $headers = $request->headers->all('Idempotency-Key');

        if ($headers === []) {
            return null;
        }

        $header = Arr::get($headers, 0, null);

        if (count($headers) !== 1 || $header === null || preg_match('/\A[\x21-\x2b\x2d-\x7e]{1,255}\z/', $header) !== 1) {
            $this->reject('Idempotency-Key', __('vendra-order-api::messages.idempotency_key_invalid'));
        }

        return hash('sha256', json_encode([
            $this->tenantResolver->currentId(),
            $user->getMorphClass(),
            $user->getKey(),
            $header,
        ], JSON_THROW_ON_ERROR));
    }

    private function resolveCart(string $token, Model $user): Cart
    {
        $cart = Cart::query()
            ->where('token', $token)
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->getKey())
            ->unexpired()
            ->lockForUpdate()
            ->first();

        if ($cart instanceof Cart) {
            $cart->setRelation('items', $cart->items()->lockForUpdate()->get());
        }

        if (! $cart instanceof Cart || $cart->items->count() === 0) {
            $this->reject('cartToken', __('vendra-order-api::messages.cart_not_found'));
        }

        return $cart;
    }

    /**
     * Price every cart item from one catalog query, refusing any item that cannot be bought.
     *
     * @return list<OrderLineDraft>
     */
    private function resolveLines(Cart $cart, string $currencyCode): array
    {
        $productMorphAlias = Relation::getMorphAlias(Product::class);

        $quotes = $this->productPurchaseQuoter->quote(
            $cart->items
                ->filter(fn (CartItem $item): bool => $item->sellable_type === $productMorphAlias)
                ->map(fn (CartItem $item): ProductPurchaseRequest => new ProductPurchaseRequest($item->sellable_id, $item->quantity))
                ->all(),
            $currencyCode,
        );

        $lines = [];

        foreach ($cart->items as $key => $item) {
            $quote = $quotes[$key] ?? ProductPurchaseRefusalEnum::Unavailable;

            if ($quote instanceof ProductPurchaseRefusalEnum) {
                $this->rejectItem($item, $quote);
            }

            $lines[] = new OrderLineDraft(
                sellable: $quote->product,
                name: $this->normalizeTranslations($quote->product->getTranslations('name')),
                unitAmount: $quote->unitAmount,
                quantity: $item->quantity,
                metadata: $item->metadata,
            );
        }

        return $lines;
    }

    /**
     * @param  list<OrderLineDraft>  $lines
     */
    private function deductStock(array $lines): void
    {
        $quantities = [];

        foreach ($lines as $line) {
            $product = $line->sellable;

            if (! $product instanceof Product) {
                continue;
            }

            $quantities[$product->id] = ($quantities[$product->id] ?? 0) + $line->quantity;
        }

        try {
            $this->deductProductStock->execute($quantities);
        } catch (InsufficientProductStockException $exception) {
            $this->reject('cartToken', __('vendra-order-api::messages.out_of_stock', ['product' => $exception->productId]));
        }
    }

    private function rejectItem(CartItem $item, ProductPurchaseRefusalEnum $refusal): never
    {
        $this->reject('cartToken', match ($refusal) {
            ProductPurchaseRefusalEnum::Unavailable => __('vendra-order-api::messages.sellable_unsupported', ['type' => $item->sellable_type]),
            ProductPurchaseRefusalEnum::OutOfStock => __('vendra-order-api::messages.out_of_stock', ['product' => $item->sellable_id]),
            ProductPurchaseRefusalEnum::PriceMissing => __('vendra-order-api::messages.price_missing', ['product' => $item->sellable_id]),
        });
    }

    private function resolveGateway(?string $slug): ?TransactionGateway
    {
        if ($slug === null || $slug === '') {
            return null;
        }

        $gateway = TransactionGateway::query()
            ->where('slug', $slug)
            ->active()
            ->first();

        if (! $gateway instanceof TransactionGateway) {
            $this->reject('gateway', __('vendra-order-api::messages.gateway_unavailable', ['gateway' => $slug]));
        }

        return $gateway;
    }

    /**
     * Price the delivery from the dropped pin; without one, nothing is delivered.
     */
    private function resolveDeliveryQuote(CheckoutResource $data, string $currencyCode): ?DeliveryQuote
    {
        if ($data->latitude === null || $data->longitude === null) {
            return null;
        }

        $quote = $this->zoneMatcher->quoteFor($data->latitude, $data->longitude, $currencyCode);

        if (! $quote->isDeliverable()) {
            $this->reject('latitude', __('vendra-order-api::messages.delivery_out_of_range'));
        }

        return $quote;
    }

    private function resolveSlot(?int $slotId): ?DeliverySlot
    {
        if ($slotId === null) {
            return null;
        }

        $slot = DeliverySlot::query()->active()->find($slotId);

        if (! $slot instanceof DeliverySlot) {
            $this->reject('deliverySlotId', __('vendra-order-api::messages.delivery_slot_unavailable'));
        }

        return $slot;
    }

    /**
     * Resolve an address from the caller's own profiles only.
     */
    private function resolveAddress(?int $addressId, Model $user): ?Address
    {
        if ($addressId === null) {
            return null;
        }

        $address = Address::query()
            ->whereHas('userProfile', fn (Builder $query) => $query->where('user_id', $user->getKey()))
            ->find($addressId);

        if (! $address instanceof Address) {
            $this->reject('addressId', __('vendra-order-api::messages.address_not_found'));
        }

        return $address;
    }

    /**
     * Refuse the checkout with a 422 error on the given field.
     */
    private function reject(string $property, string $message): never
    {
        throw new ValidationError(
            message: $message,
            code: $property,
            violations: [['propertyPath' => $property, 'message' => $message]],
        );
    }
}
