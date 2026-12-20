<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\UpdateStorefrontBagAction;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraCart\Models\CartItem;
use Misaf\VendraDelivery\Support\DeliveryZoneMatcher;
use Misaf\VendraOrderApi\Actions\CheckoutAction;
use Misaf\VendraOrderApi\Data\CheckoutInput;
use Misaf\VendraOrderApi\Data\CheckoutReview;
use Misaf\VendraOrderApi\Exceptions\CheckoutConflict;
use Misaf\VendraOrderApi\Exceptions\CheckoutRefused;
use Misaf\VendraProduct\Data\ProductPurchaseQuote;
use Misaf\VendraProduct\Data\ProductPurchaseRequest;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraProduct\Services\ProductPurchaseQuoter;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use Misaf\VendraTransaction\Models\TransactionGateway;
use Misaf\VendraUser\Models\User;

final readonly class StorefrontOrderingController
{
    private const string GATEWAY = 'bank-transfer';

    public function __construct(private ProductPurchaseQuoter $quoter) {}

    public function show(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        $gateway = TransactionGateway::query()->active()->where('slug', self::GATEWAY)->first();
        $currency = ProductPrice::defaultCurrencyCode();
        $lines = $this->bagLines($this->cart($customer), $currency);

        return $this->reply([
            'lines' => $lines,
            'currencyCode' => $currency,
            'linesAmount' => $this->linesAmount($lines),
            'bankTransfer' => $gateway !== null,
        ]);
    }

    public function update(Request $request, UpdateStorefrontBagAction $update): JsonResponse
    {
        $customer = $this->customer($request);
        $request->validate([
            'productId' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:0,99'],
            'add' => ['sometimes', 'boolean'],
        ]);
        $update->execute($customer, $request->integer('productId'), $request->integer('quantity'), $request->boolean('add'));

        return $this->show($request);
    }

    public function create(Request $request, DeliveryZoneMatcher $matcher): JsonResponse
    {
        $customer = $this->customer($request);
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'recipientName' => ['required', 'string', 'max:255'],
            'paymentReference' => ['nullable', 'string', 'max:255'],
        ]);
        $currency = ProductPrice::defaultCurrencyCode();
        $cart = $this->cart($customer);
        $lines = $this->bagLines($cart, $currency);
        if (! $cart instanceof Cart || $lines === []) {
            return $this->reply(['code' => 'bag'], 422);
        }

        $gateway = TransactionGateway::query()->active()->where('slug', self::GATEWAY)->first();
        if (! $gateway instanceof TransactionGateway) {
            return $this->reply(['code' => 'gateway'], 422);
        }

        $latitude = $request->float('latitude');
        $longitude = $request->float('longitude');
        $quote = $matcher->quoteFor($latitude, $longitude, $currency);
        if (! $quote->isDeliverable()) {
            return $this->reply(['code' => 'delivery'], 422);
        }

        $items = [];
        foreach ($lines as $line) {
            if ($line['unitAmount'] === null) {
                return $this->reply(['code' => 'bag'], 422);
            }

            $items[$line['productId']] = ['quantity' => $line['quantity'], 'unitAmount' => $line['unitAmount']];
        }

        $key = (string) Str::uuid();
        $review = Crypt::encryptString(json_encode([
            'customerId' => $customer->id,
            'tenantId' => TenantAwareness::currentId(),
            'cart' => $cart->token,
            'key' => $key,
            'currency' => $currency,
            'items' => $items,
            'deliveryAmount' => $quote->feeAmount,
            'expiresAt' => now()->addMinutes(15)->getTimestamp(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'recipientName' => $request->string('recipientName')->toString(),
            'paymentReference' => $request->filled('paymentReference') ? $request->string('paymentReference')->toString() : null,
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

        return $this->reply([
            'review' => $review,
            'key' => $key,
            'lines' => $lines,
            'currencyCode' => $currency,
            'linesAmount' => $this->linesAmount($lines),
            'deliveryAmount' => $quote->feeAmount,
            'totalAmount' => $this->linesAmount($lines) + $quote->feeAmount,
            'paymentName' => $gateway->getTranslations('name'),
        ]);
    }

    public function store(Request $request, CheckoutAction $checkout): JsonResponse
    {
        $customer = $this->customer($request);
        $request->validate(['review' => ['required', 'string', 'max:65536']]);
        $keys = $request->headers->all('Idempotency-Key');
        $key = $keys[0] ?? '';
        if (count($keys) !== 1 || ! preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $key)) {
            return $this->reply(['code' => 'key'], 422);
        }

        try {
            $review = json_decode(Crypt::decryptString($request->string('review')->toString()), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return $this->reply(['code' => 'review'], 422);
        }

        if (! is_array($review)
            || ($review['key'] ?? null) !== $key
            || ($review['customerId'] ?? null) !== $customer->id
            || ($review['tenantId'] ?? null) !== TenantAwareness::currentId()) {
            return $this->reply(['code' => 'review'], 422);
        }

        try {
            $items = [];
            foreach (Arr::array($review, 'items') as $id => $item) {
                if (! is_int($id) || ! is_array($item)) {
                    return $this->reply(['code' => 'review'], 422);
                }

                $items[$id] = ['quantity' => Arr::integer($item, 'quantity'), 'unitAmount' => Arr::integer($item, 'unitAmount')];
            }
            $order = $checkout->execute(new CheckoutInput(
                cartToken: Arr::string($review, 'cart'),
                currencyCode: Arr::string($review, 'currency'),
                gateway: self::GATEWAY,
                paymentReference: isset($review['paymentReference']) ? Arr::string($review, 'paymentReference') : null,
                cardMessage: null,
                recipientName: Arr::string($review, 'recipientName'),
                addressId: null,
                latitude: Arr::float($review, 'latitude'),
                longitude: Arr::float($review, 'longitude'),
                deliveryDate: null,
                deliverySlotId: null,
            ), $customer, $key, new CheckoutReview($items, Arr::integer($review, 'deliveryAmount'), Arr::integer($review, 'expiresAt')));
        } catch (InvalidArgumentException) {
            return $this->reply(['code' => 'review'], 422);
        } catch (CheckoutRefused $refused) {
            return $this->reply(['code' => match ($refused->field) {
                'cartToken' => 'bag',
                'latitude' => 'delivery',
                'gateway' => 'gateway',
                default => 'review',
            }], 422);
        } catch (CheckoutConflict) {
            return $this->reply(['code' => 'key'], 409);
        }

        return $this->reply([
            'order' => [
                'id' => $order->id,
                'number' => $order->number,
                'currencyCode' => $order->currency_code,
                'totalAmount' => (int) $order->total_amount->getAmount(),
            ],
        ], 201);
    }

    private function customer(Request $request): User
    {
        $customer = $request->user();
        abort_unless($customer instanceof User && $customer->mayUseStorefrontSession(), 403);

        return $customer;
    }

    private function cart(User $customer): ?Cart
    {
        return Cart::query()->unexpired()->where('storefront_customer_id', $customer->id)
            ->whereMorphedTo('owner', $customer)->with('items')->first();
    }

    /** @return list<array{productId: int, quantity: int, name: array<array-key, mixed>, unitAmount: int|null}> */
    private function bagLines(?Cart $cart, string $currency): array
    {
        if (! $cart instanceof Cart) {
            return [];
        }

        $alias = Relation::getMorphAlias(Product::class);
        $items = $cart->items->filter(static fn (CartItem $item): bool => $item->sellable_type === $alias);
        $quotes = $this->quoter->quote($items->map(
            static fn (CartItem $item): ProductPurchaseRequest => new ProductPurchaseRequest($item->sellable_id, $item->quantity),
        )->all(), $currency);

        return array_values($items->map(static function (CartItem $item, int $key) use ($quotes): array {
            $quote = $quotes[$key];

            return [
                'productId' => $item->sellable_id,
                'quantity' => $item->quantity,
                'name' => $quote instanceof ProductPurchaseQuote ? $quote->product->getTranslations('name') : [],
                'unitAmount' => $quote instanceof ProductPurchaseQuote ? $quote->unitAmount : null,
            ];
        })->all());
    }

    /** @param list<array{quantity: int, unitAmount: int|null}> $lines */
    private function linesAmount(array $lines): int
    {
        return array_sum(array_map(static fn (array $line): int => $line['quantity'] * ($line['unitAmount'] ?? 0), $lines));
    }

    /** @param array<string, mixed> $data */
    private function reply(array $data, int $status = 200): JsonResponse
    {
        if ($status === 422 && isset($data['code'])) {
            $data['violations'] = [['propertyPath' => $data['code'], 'message' => 'Checkout refused.']];
        }

        return response()->json($data, $status, headers: ['Cache-Control' => 'private, no-store']);
    }
}
