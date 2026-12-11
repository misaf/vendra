<?php

declare(strict_types=1);

namespace App\Actions;

use App\Support\CartHandoffQuotes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraCart\Models\CartHandoff;
use Misaf\VendraProduct\Data\ProductPurchaseQuote;

final readonly class RedeemCartHandoffAction
{
    public function __construct(private CartHandoffQuotes $quotes) {}

    /** @return array{cart: Cart, currencyCode: string, lines: list<array{quote: ProductPurchaseQuote, quantity: int}>}|null */
    public function execute(string $token, Model $customer): ?array
    {
        return DB::transaction(function () use ($token, $customer): ?array {
            $handoff = CartHandoff::query()
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($handoff === null) {
                return null;
            }

            $lines = $this->quotes->forSelection($handoff->lines, $handoff->currency_code);
            $cart = new Cart(['token' => Str::uuid()->toString()]);
            $cart->owner()->associate($customer);
            $cart->save();

            $cart->items()->createMany(array_map(static fn (array $line): array => [
                'sellable_type' => Arr::get($line, 'quote')->product->getMorphClass(),
                'sellable_id' => Arr::get($line, 'quote')->product->getKey(),
                'quantity' => Arr::get($line, 'quantity'),
            ], $lines));

            $handoff->delete();

            return ['cart' => $cart, 'currencyCode' => $handoff->currency_code, 'lines' => $lines];
        }, attempts: 3);
    }
}
