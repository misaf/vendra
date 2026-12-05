<?php

declare(strict_types=1);

namespace App\Support;

use ApiPlatform\Laravel\ApiResource\ValidationError;
use Illuminate\Support\Arr;
use Misaf\VendraProduct\Data\ProductPurchaseQuote;
use Misaf\VendraProduct\Data\ProductPurchaseRequest;
use Misaf\VendraProduct\Services\ProductPurchaseQuoter;

final readonly class CartHandoffQuotes
{
    public function __construct(private ProductPurchaseQuoter $quoter) {}

    /**
     * @param  list<array{productId: int, quantity: int}>  $lines
     * @return list<array{quote: ProductPurchaseQuote, quantity: int}>
     */
    public function forSelection(array $lines, string $currencyCode): array
    {
        $requests = array_map(
            static fn (array $line): ProductPurchaseRequest => new ProductPurchaseRequest(
                Arr::integer($line, 'productId'),
                Arr::integer($line, 'quantity'),
            ),
            $lines,
        );
        $quotes = $this->quoter->quote($requests, $currencyCode);
        $result = [];

        foreach ($quotes as $index => $quote) {
            if (! $quote instanceof ProductPurchaseQuote) {
                $property = "lines.{$index}.productId";
                $message = __('validation.exists', ['attribute' => $property]);
                throw new ValidationError(message: $message, code: $property, violations: [
                    ['propertyPath' => $property, 'message' => $message],
                ]);
            }

            $result[] = ['quote' => $quote, 'quantity' => $requests[$index]->quantity];
        }

        return $result;
    }
}
