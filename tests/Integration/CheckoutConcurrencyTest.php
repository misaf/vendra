<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Misaf\VendraCart\Models\Cart;
use Misaf\VendraCart\Models\CartItem;
use Misaf\VendraOrder\Models\Order;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductCategory;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;
use Misaf\VendraUser\Models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/** @return array{url: string, tokens: array{string, string}, product: Product, carts: list<Cart>} */
function competingCheckoutFixtures(int $stock, int $cartCount): array
{
    $store = Store::factory()->active()->createOne();
    $host = 'checkout.integration.test';
    StoreDomain::factory()->for($store)->createOne(['name' => $host, 'active' => true]);

    return $store->execute(function () use ($host, $stock, $cartCount): array {
        $customer = User::factory()->createOne();
        $category = ProductCategory::factory()->active()->createOne();
        $product = Product::factory()->forCategory($category)->createOne([
            'in_stock' => true,
            'quantity' => $stock,
        ]);
        ProductPrice::factory()->forProduct($product)->createOne(['currency_code' => 'USD', 'price' => 4800]);
        $carts = Cart::factory()->count($cartCount)->forOwner($customer)->create();

        foreach ($carts as $cart) {
            CartItem::factory()->forCart($cart)->forSellable($product)->createOne(['quantity' => 1]);
        }

        return [
            'url' => "https://{$host}/api/sales/checkout",
            // Sanctum updates the token's last-used timestamp, so give each client its own row.
            'tokens' => [
                $customer->createToken('checkout-first')->plainTextToken,
                $customer->createToken('checkout-second')->plainTextToken,
            ],
            'product' => $product,
            'carts' => $carts->all(),
        ];
    });
}

function waitForCheckoutLock(Process $checkout, string $sqlPattern): void
{
    $deadline = hrtime(true) + 10_000_000_000;

    // Both clients use the same MySQL account, which can inspect its own sessions without PROCESS privileges.
    while ($checkout->isRunning() && hrtime(true) < $deadline) {
        foreach (DB::select('SHOW FULL PROCESSLIST') as $session) {
            if ($session->Db === DB::connection()->getDatabaseName() && preg_match($sqlPattern, (string) $session->Info) === 1) {
                return;
            }
        }

        Sleep::usleep(20_000);
    }

    Assert::fail("The second checkout never reached the expected MySQL statement ({$sqlPattern}).\n"
        .$checkout->getOutput().$checkout->getErrorOutput());
}

/** @return array{status: int, body: string} */
function competingCheckoutResponse(Process $checkout): array
{
    throw_if($checkout->wait() !== 0, ProcessFailedException::class, $checkout);

    return json_decode($checkout->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

it('waits for the stock lock and rejects the second checkout for the last unit with 422', function (): void {
    ['url' => $url, 'tokens' => [$firstToken, $secondToken], 'product' => $product, 'carts' => [$firstCart, $secondCart]] = competingCheckoutFixtures(stock: 1, cartCount: 2);
    $checkout = $this->phpProcess(['tests/Support/checkout-request.php'])->setInput(json_encode([
        'url' => $url,
        'token' => $secondToken,
        'key' => 'second-order',
        'payload' => ['cartToken' => $secondCart->token, 'currencyCode' => 'USD'],
    ], JSON_THROW_ON_ERROR));

    try {
        DB::transaction(function () use ($url, $firstToken, $firstCart, $checkout): void {
            $this->postJson($url, ['cartToken' => $firstCart->token, 'currencyCode' => 'USD'], [
                'Authorization' => 'Bearer '.$firstToken,
                'Idempotency-Key' => 'first-order',
            ])->assertCreated();

            $checkout->start();
            waitForCheckoutLock($checkout, '/^select .* from `products` .* for update$/i');
        });

        $result = competingCheckoutResponse($checkout);
        expect(Arr::get($result, 'status'))->toBe(422, Arr::get($result, 'body'));
    } finally {
        $checkout->stop();
    }

    $store = Store::query()->findOrFail($product->tenant_id);
    $store->execute(function () use ($product, $firstCart, $secondCart): void {
        expect(Order::query()->sole()->lines()->sole()->quantity)->toBe(1)
            ->and($product->refresh()->quantity)->toBe(0)
            ->and($product->in_stock)->toBeFalse()
            ->and($firstCart->items()->count())->toBe(0)
            ->and($secondCart->items()->count())->toBe(1)
            ->and(DB::table('checkout_requests')->count())->toBe(1);
    });
});

it('waits for the idempotency key and returns the same order to the concurrent caller', function (): void {
    ['url' => $url, 'tokens' => [$firstToken, $secondToken], 'product' => $product, 'carts' => [$cart]] = competingCheckoutFixtures(stock: 2, cartCount: 1);
    $payload = ['cartToken' => $cart->token, 'currencyCode' => 'USD'];
    $key = 'same-order';
    $checkout = $this->phpProcess(['tests/Support/checkout-request.php'])->setInput(json_encode([
        'url' => $url,
        'token' => $secondToken,
        'key' => $key,
        'payload' => $payload,
    ], JSON_THROW_ON_ERROR));

    try {
        $orderId = DB::transaction(function () use ($url, $firstToken, $payload, $key, $checkout): int {
            $response = $this->postJson($url, $payload, [
                'Authorization' => 'Bearer '.$firstToken,
                'Idempotency-Key' => $key,
            ])->assertCreated();

            $checkout->start();
            waitForCheckoutLock($checkout, '/^insert into `checkout_requests` /i');

            return $response->json('id');
        });

        $result = competingCheckoutResponse($checkout);
        expect(Arr::get($result, 'status'))->toBe(201, Arr::get($result, 'body'))
            ->and(Arr::get(json_decode(Arr::get($result, 'body'), true, flags: JSON_THROW_ON_ERROR), 'id'))->toBe($orderId);
    } finally {
        $checkout->stop();
    }

    $store = Store::query()->findOrFail($product->tenant_id);
    $store->execute(function () use ($product, $cart, $orderId): void {
        expect(Order::query()->sole()->id)->toBe($orderId)
            ->and($product->refresh()->quantity)->toBe(1)
            ->and($cart->items()->count())->toBe(0)
            ->and((int) DB::table('checkout_requests')->sole()->order_id)->toBe($orderId);
    });
});
