<?php

declare(strict_types=1);

namespace Misaf\VendraOrderApi\Data;

use Misaf\VendraOrder\Data\OrderLineDraft;

final readonly class CheckoutReview
{
    /** @param array<int, array{quantity: int, unitAmount: int}> $items */
    public function __construct(
        public array $items,
        public int $deliveryAmount,
        public int $expiresAt,
    ) {}

    /** @param list<OrderLineDraft> $lines */
    public function matches(array $lines, int $deliveryAmount): bool
    {
        $items = [];
        foreach ($lines as $line) {
            $id = $line->sellable->getKey();
            if (! is_int($id)) {
                return false;
            }

            $items[$id] = ['quantity' => $line->quantity, 'unitAmount' => $line->unitAmount];
        }

        return now()->getTimestamp() < $this->expiresAt
            && $deliveryAmount === $this->deliveryAmount
            && $items == $this->items;
    }
}
