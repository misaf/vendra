<?php

declare(strict_types=1);

use App\Actions\IssueStorefrontCustomerTokenAction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Misaf\VendraDelivery\Database\Factories\DeliveryZoneFactory;
use Misaf\VendraDelivery\Models\Delivery;
use Misaf\VendraOrder\Models\Order;
use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Database\Factories\ProductPriceFactory;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;
use Misaf\VendraTransaction\Database\Factories\TransactionGatewayFactory;
use Misaf\VendraUser\Models\User;

beforeEach(function (): void {
    config()->set('vendra-tenant.central_host', 'vendra.test');
    $this->store = Store::factory()->active()->createOne();
    StoreDomain::factory()->for($this->store)->create(['name' => 'flowers.example.test', 'active' => true]);
    $this->base = 'https://api.vendra.test/api/storefront';
    $this->pin = ['latitude' => 35.7219, 'longitude' => 51.2334, 'recipientName' => 'Delivery customer'];
    [$this->product, $this->gateway, $this->zone, $this->headers, $this->otherHeaders] = $this->store->execute(function (): array {
        $product = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->createOne())
            ->createOne(['in_stock' => true, 'quantity' => 3]);
        ProductPriceFactory::new()->forProduct($product)->createOne([
            'price' => 4800, 'currency_code' => ProductPrice::defaultCurrencyCode(),
        ]);
        $gateway = TransactionGatewayFactory::new()->createOne(['slug' => 'bank-transfer', 'active' => true]);
        $zone = DeliveryZoneFactory::new()->active()->chargingWithin(30, 1500)->createOne([
            'origin_latitude' => 35.6892,
            'origin_longitude' => 51.3890,
            'currency_code' => ProductPrice::defaultCurrencyCode(),
        ]);
        $headers = function (): array {
            $customer = User::factory()->createOne(['password' => Hash::make('fixture-password')]);
            $credential = resolve(IssueStorefrontCustomerTokenAction::class)
                ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken;

            return ['Authorization' => 'Bearer '.$credential, 'Origin' => 'https://flowers.example.test'];
        };

        return [$product, $gateway, $zone, $headers(), $headers()];
    });
});

it('adds a catalog product to a private bag and recovers the committed order after the review expires', function (): void {
    $host = $this->base;
    $this->getJson("$host/bag", ['Origin' => $this->headers['Origin']])->assertUnauthorized();
    Auth::forgetGuards();
    $this->putJson("$host/bag", ['productId' => $this->product->id, 'quantity' => 2], $this->headers)
        ->assertOk()->assertJsonPath('lines.0.productId', $this->product->id)->assertJsonPath('linesAmount', 9600);
    Auth::forgetGuards();
    $this->getJson("$host/bag", $this->otherHeaders)->assertOk()->assertJsonCount(0, 'lines');

    $other = Store::factory()->active()->createOne();
    StoreDomain::factory()->for($other)->create(['name' => 'other.example.test', 'active' => true]);
    Auth::forgetGuards();
    $this->getJson("$host/bag", [...$this->headers, 'Origin' => 'https://other.example.test'])->assertUnauthorized();

    Auth::forgetGuards();
    $quote = $this->postJson("$host/checkout/review", [...$this->pin, 'paymentReference' => 'TRF-8891'], $this->headers)
        ->assertOk()->assertJsonPath('deliveryAmount', 1500)->assertJsonPath('totalAmount', 11100);
    $payload = ['review' => $quote->json('review')];
    $headers = [...$this->headers, 'Idempotency-Key' => $quote->json('key')];
    Auth::forgetGuards();
    $this->postJson("$host/checkout", $payload, [...$this->otherHeaders, 'Idempotency-Key' => $quote->json('key')])
        ->assertUnprocessable();
    Auth::forgetGuards();
    $first = $this->postJson("$host/checkout", $payload, $headers)->assertCreated()->assertJsonPath('order.totalAmount', 11100);
    $this->travel(16)->minutes();
    Auth::forgetGuards();
    $this->postJson("$host/checkout", $payload, $headers)->assertCreated()->assertExactJson($first->json());
    Auth::forgetGuards();
    $this->getJson("$host/bag", $this->headers)->assertOk()->assertJsonCount(0, 'lines');

    $this->store->execute(function (): void {
        expect(Order::query()->sole()->payment_reference)->toBe('TRF-8891')
            ->and(Delivery::query()->sole()->recipient_name)->toBe('Delivery customer')
            ->and($this->product->refresh()->quantity)->toBe(1);
    });
});

it('refuses unusable reviews without writing an order or clearing the bag', function (string $change, string $code): void {
    $host = $this->base;
    $this->putJson("$host/bag", ['productId' => $this->product->id, 'quantity' => 2], $this->headers)->assertOk();
    Auth::forgetGuards();
    $this->postJson("$host/checkout/review", [...$this->pin, 'latitude' => 0, 'longitude' => 0], $this->headers)
        ->assertUnprocessable()->assertJsonPath('code', 'delivery');
    Auth::forgetGuards();
    $quote = $this->postJson("$host/checkout/review", $this->pin, $this->headers)->assertOk();

    $this->store->execute(function () use ($change): void {
        match ($change) {
            'price' => ProductPriceFactory::new()->forProduct($this->product)->createOne([
                'price' => 5000, 'currency_code' => ProductPrice::defaultCurrencyCode(),
            ]),
            'stock' => $this->product->update(['quantity' => 1]),
            'fee' => $this->zone->update(['fee_amount' => 1600]),
            'gateway' => $this->gateway->update(['active' => false]),
            'expiry' => $this->travel(16)->minutes(),
        };
    });
    Auth::forgetGuards();
    $this->postJson("$host/checkout", ['review' => $quote->json('review')], [...$this->headers, 'Idempotency-Key' => $quote->json('key')])
        ->assertUnprocessable()->assertJsonPath('code', $code);
    Auth::forgetGuards();
    $this->getJson("$host/bag", $this->headers)->assertOk()->assertJsonPath('lines.0.quantity', 2);
    expect(Order::query()->count())->toBe(0);
})->with([
    'changed price' => ['price', 'review'],
    'changed stock' => ['stock', 'bag'],
    'changed fee' => ['fee', 'review'],
    'disabled payment' => ['gateway', 'gateway'],
    'expired review' => ['expiry', 'review'],
]);
