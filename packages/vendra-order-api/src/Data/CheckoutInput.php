<?php

declare(strict_types=1);

namespace Misaf\VendraOrderApi\Data;

final readonly class CheckoutInput
{
    public function __construct(
        public string $cartToken,
        public ?string $currencyCode,
        public ?string $gateway,
        public ?string $paymentReference,
        public ?string $cardMessage,
        public ?string $recipientName,
        public ?int $addressId,
        public ?float $latitude,
        public ?float $longitude,
        public ?string $deliveryDate,
        public ?int $deliverySlotId,
    ) {}
}
