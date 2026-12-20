<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraProduct\Data\ProductPurchaseQuote;
use Misaf\VendraProduct\Data\ProductPurchaseRequest;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraProduct\Services\ProductPurchaseQuoter;
use Misaf\VendraUser\Models\User;

final readonly class UpdateStorefrontBagAction
{
    public function __construct(private ProductPurchaseQuoter $quoter) {}

    public function execute(User $customer, int $productId, int $quantity, bool $add): void
    {
        DB::transaction(function () use ($customer, $productId, $quantity, $add): void {
            User::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $cart = Cart::query()->where('storefront_customer_id', $customer->id)
                ->whereMorphedTo('owner', $customer)->lockForUpdate()->first();

            if ($cart instanceof Cart && $cart->expires_at?->isPast()) {
                $cart->forceFill(['storefront_customer_id' => null])->save();
                $cart = null;
            }

            $sellable = ['sellable_type' => Relation::getMorphAlias(Product::class), 'sellable_id' => $productId];
            if ($quantity === 0) {
                $cart?->items()->where($sellable)->delete();

                return;
            }

            if ($add && $cart?->items()->where($sellable)->exists()) {
                return;
            }

            if ($cart instanceof Cart && $cart->items()->count() >= 50 && ! $cart->items()->where($sellable)->exists()) {
                throw ValidationException::withMessages(['productId' => __('vendra-order-api::messages.cart_not_found')]);
            }

            [$quote] = $this->quoter->quote([new ProductPurchaseRequest($productId, $quantity)], ProductPrice::defaultCurrencyCode());
            if (! $quote instanceof ProductPurchaseQuote) {
                throw ValidationException::withMessages(['productId' => __('vendra-order-api::messages.cart_not_found')]);
            }

            if (! $cart instanceof Cart) {
                $cart = new Cart(['token' => (string) Str::uuid()]);
                $cart->owner()->associate($customer);
                $cart->forceFill(['storefront_customer_id' => $customer->id])->save();
            }

            $cart->items()->updateOrCreate($sellable, ['quantity' => $quantity]);
        }, attempts: 3);
    }
}
