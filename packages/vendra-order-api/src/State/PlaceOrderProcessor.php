<?php

declare(strict_types=1);

namespace Misaf\VendraOrderApi\State;

use ApiPlatform\Laravel\ApiResource\ValidationError;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Misaf\VendraOrderApi\Actions\CheckoutAction;
use Misaf\VendraOrderApi\ApiResource\CheckoutResource;
use Misaf\VendraOrderApi\ApiResource\OrderResource;
use Misaf\VendraOrderApi\Data\CheckoutInput;
use Misaf\VendraOrderApi\Exceptions\CheckoutConflict;
use Misaf\VendraOrderApi\Exceptions\CheckoutRefused;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** @implements ProcessorInterface<CheckoutResource, OrderResource> */
final readonly class PlaceOrderProcessor implements ProcessorInterface
{
    public function __construct(
        private CheckoutAction $checkout,
        private OrderMapper $orderMapper,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrderResource
    {
        $user = Auth::user();

        if (! $user instanceof Model) {
            throw $this->validationError('cartToken', __('vendra-order-api::messages.cart_not_found'));
        }

        $request = Arr::get($context, 'request', null);
        $key = $request instanceof Request ? $this->idempotencyKey($request) : null;

        try {
            $order = $this->checkout->execute(new CheckoutInput(
                cartToken: $data->cartToken,
                currencyCode: $data->currencyCode,
                gateway: $data->gateway,
                paymentReference: $data->paymentReference,
                cardMessage: $data->cardMessage,
                recipientName: $data->recipientName,
                addressId: $data->addressId,
                latitude: $data->latitude,
                longitude: $data->longitude,
                deliveryDate: $data->deliveryDate,
                deliverySlotId: $data->deliverySlotId,
            ), $user, $key);
        } catch (CheckoutRefused $exception) {
            throw $this->validationError($exception->field, $exception->getMessage());
        } catch (CheckoutConflict $exception) {
            throw new ConflictHttpException($exception->getMessage(), $exception);
        }

        return $this->orderMapper->map($order);
    }

    private function idempotencyKey(Request $request): ?string
    {
        $headers = $request->headers->all('Idempotency-Key');

        if ($headers === []) {
            return null;
        }

        $header = Arr::get($headers, 0, null);

        if (count($headers) !== 1 || $header === null || preg_match('/\A[\x21-\x2b\x2d-\x7e]{1,255}\z/', $header) !== 1) {
            throw $this->validationError('Idempotency-Key', __('vendra-order-api::messages.idempotency_key_invalid'));
        }

        return $header;
    }

    private function validationError(string $property, string $message): ValidationError
    {
        return new ValidationError(
            message: $message,
            code: $property,
            violations: [['propertyPath' => $property, 'message' => $message]],
        );
    }
}
