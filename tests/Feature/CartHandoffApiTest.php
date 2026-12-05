<?php

declare(strict_types=1);

use Misaf\VendraCart\Database\Factories\CartFactory;
use Misaf\VendraCart\Database\Factories\CartItemFactory;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraCart\Models\CartHandoff;
use Misaf\VendraProduct\Actions\DeductProductStockAction;
use Misaf\VendraProduct\Actions\RestockProductsAction;
use Misaf\VendraProduct\Actions\SetProductStockAction;
use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Database\Factories\ProductPriceFactory;
use Misaf\VendraProduct\Models\Product;

beforeEach(function (): void {
    makeCurrentTestTenant();
});

function cartHandoffProduct(): Product
{
    $product = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->createOne())
        ->createOne(['quantity' => 5, 'in_stock' => true]);
    ProductPriceFactory::new()->forProduct($product)->forCurrencyCode('USD')->createOne(['price' => 2500]);

    return $product;
}

it('restores a counter selection once with current prices in a separate customer cart', function (): void {
    $product = cartHandoffProduct();
    $customer = createTestUser();
    $existing = CartFactory::new()->forOwner($customer)->createOne();
    CartItemFactory::new()->forCart($existing)->forSellable($product)->createOne(['quantity' => 1]);

    $issued = $this->postJson('/api/sales/cart-handoffs', [
        'currencyCode' => 'USD',
        'lines' => [['productId' => $product->id, 'quantity' => 2]],
    ])->assertCreated();
    $token = $issued->json('token');
    expect(CartHandoff::query()->sole()->token_hash)->toBe(hash('sha256', $token));

    ProductPriceFactory::new()->forProduct($product)->forCurrencyCode('USD')->createOne(['price' => 2800]);

    $redeemed = $this->actingAs($customer)->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])
        ->assertCreated()
        ->assertJsonPath('currencyCode', 'USD')
        ->assertJsonPath('lines.0.productId', $product->id)
        ->assertJsonPath('lines.0.quantity', 2)
        ->assertJsonPath('lines.0.unitMinorAmount', 2800);

    $cart = Cart::query()->where('token', $redeemed->json('cartToken'))->sole();
    expect($cart->owner_id)->toBe($customer->id)
        ->and($cart->owner_type)->toBe($customer->getMorphClass())
        ->and($cart->items()->sole()->quantity)->toBe(2)
        ->and($existing->items()->sole()->quantity)->toBe(1)
        ->and($product->refresh()->quantity)->toBe(5);

    $this->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])->assertNotFound();
    expect(Cart::query()->count())->toBe(2);
});

it('rejects a token when used by a guest, another tenant, or after expiry', function (): void {
    $product = cartHandoffProduct();
    $tenant = currentTestTenant();
    $customer = createTestUser();

    $token = $this->postJson('/api/sales/cart-handoffs', [
        'currencyCode' => 'USD',
        'lines' => [['productId' => $product->id, 'quantity' => 2]],
    ])->assertCreated()->json('token');

    $this->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])->assertUnauthorized();

    makeCurrentTestTenant();
    $this->actingAs(createTestUser())->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])->assertNotFound();

    switchToTestTenant($tenant);
    $this->travel(15)->minutes();
    $this->actingAs($customer)->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])->assertNotFound();

    expect(Cart::query()->count())->toBe(0);
    $this->artisan('vendra-cart:prune-expired')->assertSuccessful();
    expect(CartHandoff::query()->count())->toBe(0);
});

it('revalidates stock on redemption and keeps the token available after a failed quote', function (): void {
    $product = cartHandoffProduct();
    $customer = createTestUser();
    $token = $this->postJson('/api/sales/cart-handoffs', [
        'currencyCode' => 'USD',
        'lines' => [['productId' => $product->id, 'quantity' => 2]],
    ])->assertCreated()->json('token');

    resolve(DeductProductStockAction::class)->execute([$product->id => 5]);

    $this->actingAs($customer)->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])
        ->assertUnprocessable()
        ->assertJsonPath('violations.0.propertyPath', 'lines.0.productId');
    expect(Cart::query()->count())->toBe(0)
        ->and(CartHandoff::query()->count())->toBe(1);

    resolve(RestockProductsAction::class)->execute([$product->id => 2]);
    resolve(SetProductStockAction::class)->execute($product->refresh(), true);

    $this->postJson('/api/sales/cart-handoffs/redeem', ['token' => $token])->assertCreated();
});

it('rejects duplicate or unsupported counter selections without issuing a token', function (): void {
    $product = cartHandoffProduct();
    $line = ['productId' => $product->id, 'quantity' => 1];

    $this->postJson('/api/sales/cart-handoffs', ['currencyCode' => 'USD', 'lines' => [$line, $line]])
        ->assertUnprocessable();
    $this->postJson('/api/sales/cart-handoffs', [
        'currencyCode' => 'USD',
        'lines' => [[...$line, 'price' => 1]],
    ])->assertUnprocessable();

    expect(CartHandoff::query()->count())->toBe(0);
});
