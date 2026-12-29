<?php

declare(strict_types=1);

use App\Actions\IssueStorefrontCustomerTokenAction;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Misaf\VendraOrder\Database\Factories\OrderFactory;
use Misaf\VendraOrder\Database\Factories\OrderLineFactory;
use Misaf\VendraPermission\Models\Role;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraStore\Enums\StorefrontDesiredState;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraUser\Actions\UpdateUserPasswordAction;
use Misaf\VendraUser\Models\User;
use Misaf\VendraWishlist\Database\Factories\WishlistFactory;
use Misaf\VendraWishlist\Database\Factories\WishlistItemFactory;
use Misaf\VendraWishlist\Models\WishlistItem;

beforeEach(function (): void {
    config()->set('vendra-tenant.central_host', 'vendra.test');
});

function storefrontCustomerSessionStore(string $domain): Store
{
    $store = Store::factory()->active()->create();
    StoreDomain::factory()->for($store)->create(['name' => $domain, 'active' => true]);

    return $store;
}

it('restores a real bearer session only in its store and denies unrelated API operations', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $other = storefrontCustomerSessionStore('second.example.test');
    $customer = $store->execute(fn (): User => User::factory()->create(['password' => Hash::make('fixture-password')]));
    $other->execute(fn (): User => User::factory()->create(['email' => $customer->email]));
    $credential = $store->execute(fn (): string => resolve(IssueStorefrontCustomerTokenAction::class)
        ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken);
    $session = 'https://api.vendra.test/api/customers/session';
    $headers = ['Authorization' => 'Bearer '.$credential, 'Origin' => 'https://first.example.test'];

    $this->getJson($session, ['Origin' => $headers['Origin']])->assertUnauthorized();
    Auth::forgetGuards();
    $this->getJson($session, [...$headers, 'Origin' => 'https://second.example.test'])->assertUnauthorized();
    Auth::forgetGuards();
    $this->getJson($session, $headers)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('id', $customer->id)
        ->assertJsonPath('email', $customer->email)
        ->assertJsonMissingPath('token');
    Auth::forgetGuards();
    $this->getJson('https://api.vendra.test/api/customers/wishlists/1', $headers)->assertUnauthorized();
    Auth::forgetGuards();
    $this->deleteJson($session, headers: $headers)->assertNoContent();
    Auth::forgetGuards();
    $this->getJson($session, $headers)->assertUnauthorized();
});

it('lists, saves and removes only the signed-in customer’s products in their storefront', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    storefrontCustomerSessionStore('second.example.test');
    [$product, $otherItem, $credential] = $store->execute(function (): array {
        $product = ProductFactory::new()->createOne();
        $customer = User::factory()->create(['password' => Hash::make('fixture-password')]);
        $otherWishlist = WishlistFactory::new()->forOwner(User::factory()->create())->createOne();
        $otherItem = WishlistItemFactory::new()->forWishlist($otherWishlist)->createOne();
        $credential = resolve(IssueStorefrontCustomerTokenAction::class)
            ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken;

        return [$product, $otherItem, $credential];
    });
    $base = 'https://api.vendra.test/api/customers';
    $headers = ['Authorization' => 'Bearer '.$credential, 'Origin' => 'https://first.example.test'];

    $this->getJson("$base/wishlists", [...$headers, 'Origin' => 'https://second.example.test'])->assertUnauthorized();
    Auth::forgetGuards();
    $saved = $this->postJson("$base/saved-items", ['sellableType' => 'product', 'sellableId' => $product->id], $headers)
        ->assertOk()
        ->assertJsonPath('items.0.sellableId', $product->id)
        ->json('items.0.id');
    Auth::forgetGuards();
    $this->getJson("$base/wishlists", [...$headers, 'Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.items.0.id', $saved);
    Auth::forgetGuards();
    $this->deleteJson("$base/saved-items/{$otherItem->id}", headers: $headers)->assertNotFound();
    Auth::forgetGuards();
    $this->deleteJson("$base/saved-items/$saved", headers: $headers)->assertNoContent();

    $store->execute(function () use ($saved, $otherItem): void {
        expect(WishlistItem::query()->whereKey($saved)->exists())->toBeFalse()
            ->and(WishlistItem::query()->whereKey($otherItem->id)->exists())->toBeTrue();
    });
});

it('lets a storefront session read only its own orders in the current tenant', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $other = storefrontCustomerSessionStore('second.example.test');
    $foreign = $other->execute(fn () => OrderFactory::new()->forCustomer(User::factory()->create())->createOne());
    [$owned, $hidden, $credential] = $store->execute(function (): array {
        $customer = User::factory()->create(['password' => Hash::make('fixture-password')]);
        $owned = OrderFactory::new()->forCustomer($customer)->createOne();
        $hidden = OrderFactory::new()->forCustomer(User::factory()->create())->createOne();
        $credential = resolve(IssueStorefrontCustomerTokenAction::class)
            ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken;

        return [$owned, $hidden, $credential];
    });
    $base = 'https://api.vendra.test/api/sales';
    $headers = ['Authorization' => 'Bearer '.$credential, 'Origin' => 'https://first.example.test', 'Accept' => 'application/ld+json', 'Accept-Language' => 'en'];

    $this->getJson("$base/orders/{$owned->id}", ['Origin' => $headers['Origin'], 'Accept-Language' => 'en'])->assertUnauthorized();
    Auth::forgetGuards();
    $this->getJson("$base/orders", $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $owned->id);
    Auth::forgetGuards();
    $this->getJson("$base/orders/{$owned->id}", $headers)->assertOk()->assertJsonPath('id', $owned->id);
    Auth::forgetGuards();
    $this->getJson("$base/orders/{$hidden->id}", $headers)->assertNotFound();
    Auth::forgetGuards();
    $this->getJson("$base/orders/{$foreign->id}", $headers)->assertNotFound();
    Auth::forgetGuards();
    $this->getJson("$base/orders", [...$headers, 'Origin' => 'https://second.example.test'])->assertUnauthorized();
    Auth::forgetGuards();
    $this->postJson("$base/checkout", [], $headers)->assertUnauthorized();
});

it('localizes purchased order snapshots from the storefront request language', function (string $tenantLocale): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $store->update(['locale' => $tenantLocale]);
    [$order, $credential] = $store->execute(function (): array {
        $customer = User::factory()->create(['password' => Hash::make('fixture-password')]);
        $order = OrderFactory::new()->forCustomer($customer)->createOne();
        $product = ProductFactory::new()->createOne(['name' => ['en' => 'Current English name', 'fa' => 'نام فعلی']]);
        OrderLineFactory::new()->forOrder($order)->forSellable($product)->createOne([
            'name' => ['en' => 'Purchased rose', 'fa' => 'گل خریداری‌شده'],
            'quantity' => 1,
            'unit_amount' => 4800,
            'line_amount' => 4800,
        ]);
        $credential = resolve(IssueStorefrontCustomerTokenAction::class)
            ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken;

        return [$order, $credential];
    });
    $base = 'https://api.vendra.test/api/sales/orders';
    $headers = ['Authorization' => 'Bearer '.$credential, 'Origin' => 'https://first.example.test'];
    $names = ['en' => 'Purchased rose', 'fa' => 'گل خریداری‌شده'];
    $localeBeforeRequests = app()->getLocale();

    foreach (['en', 'fa'] as $locale) {
        Auth::forgetGuards();
        $collection = $this->getJson($base, [...$headers, 'Accept' => 'application/ld+json', 'Accept-Language' => $locale])
            ->assertOk()
            ->assertHeader('Content-Language', $locale)
            ->assertJsonPath('totalItems', 1)
            ->assertJsonPath('member.0.lines.0.name', $names[$locale]);

        expect($collection->baseResponse->getVary())->toContain('Accept-Language');

        Auth::forgetGuards();
        $this->getJson("$base/{$order->id}", [...$headers, 'Accept-Language' => $locale])
            ->assertOk()
            ->assertHeader('Content-Language', $locale)
            ->assertJsonPath('lines.0.name', $names[$locale])
            ->assertJsonPath('lines.0.quantity', 1)
            ->assertJsonPath('lines.0.lineAmount', 4800);
    }

    Auth::forgetGuards();
    $this->getJson("$base/{$order->id}", [...$headers, 'Accept-Language' => 'en-US'])
        ->assertOk()
        ->assertJsonPath('lines.0.name', $names['en']);

    foreach (['', 'zz-ZZ'] as $fallbackLanguage) {
        Auth::forgetGuards();
        $this->getJson("$base/{$order->id}", [...$headers, 'Accept-Language' => $fallbackLanguage])
            ->assertOk()
            ->assertHeader('Content-Language', $tenantLocale)
            ->assertJsonPath('lines.0.name', $names[$tenantLocale]);
    }

    expect(app()->getLocale())->toBe($localeBeforeRequests);
})->with(['English tenant' => 'en', 'Persian tenant' => 'fa']);

it('denies real customer credentials after expiry or a password change', function (bool $changePassword): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $customer = $store->execute(fn (): User => User::factory()->create(['password' => Hash::make('fixture-password')]));
    $credential = $store->execute(fn (): string => resolve(IssueStorefrontCustomerTokenAction::class)
        ->execute($customer->email, 'fixture-password', now()->addHour())->plainTextToken);

    if ($changePassword) {
        resolve(UpdateUserPasswordAction::class)->execute($customer, 'new-fixture-password');
    } else {
        $this->travel(2)->hours();
    }

    $this->getJson('https://api.vendra.test/api/customers/session', [
        'Authorization' => 'Bearer '.$credential,
        'Origin' => 'https://first.example.test',
    ])->assertUnauthorized();
})->with(['expired credential' => false, 'password changed' => true]);

it('refuses to issue credentials for unverified users or a wrong password', function (bool $verified): void {
    $store = storefrontCustomerSessionStore('first.example.test');

    $store->execute(function () use ($verified): void {
        $customer = User::factory()->create([
            'email_verified_at' => $verified ? now() : null,
            'password' => Hash::make('fixture-password'),
        ]);

        expect(fn () => resolve(IssueStorefrontCustomerTokenAction::class)
            ->execute($customer->email, $verified ? 'wrong-password' : 'fixture-password', now()->addHour()))
            ->toThrow(AuthenticationException::class)
            ->and($customer->tokens()->count())->toBe(0);
    });
})->with(['unverified identity' => false, 'wrong password' => true]);

it('refuses staff identities even when their password is correct', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');

    $store->execute(function (): void {
        $customer = User::factory()->create(['password' => Hash::make('fixture-password')]);
        $customer->assignRole(Role::findOrCreate('store-staff', 'web'));

        expect(fn () => resolve(IssueStorefrontCustomerTokenAction::class)
            ->execute($customer->email, 'fixture-password', now()->addHour()))
            ->toThrow(AuthenticationException::class);
    });
});

it('stores a credential and restores it using only an opaque storefront session ID', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $secret = str_repeat('a', 64);
    config()->set("services.storefront.bff_secret_hashes.{$store->id}", hash('sha256', $secret));
    $customer = $store->execute(fn (): User => User::factory()->create([
        'email' => 'shopper@example.test',
        'password' => Hash::make(' fixture password '),
    ]));
    $session = 'https://api.vendra.test/api/customers/session';
    $origin = ['Origin' => 'https://first.example.test'];
    $backend = [...$origin, 'Authorization' => 'Bearer '.$secret];

    $issued = $this->postJson($session, [
        'email' => ' SHOPPER@EXAMPLE.TEST ',
        'password' => ' fixture password ',
    ], $backend)
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonStructure(['sessionId', 'expiresAt'])
        ->assertJsonMissingPath('accessToken');

    $sessionId = $issued->json('sessionId');
    $restored = $this->postJson($session.'/restore', ['sessionId' => $sessionId], $backend)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('customer.id', $customer->id)
        ->assertJsonPath('customer.email', $customer->email)
        ->assertJsonPath('expiresAt', $issued->json('expiresAt'));

    $token = $restored->json('accessToken');
    $current = $this->getJson($session, [...$origin, 'Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('id', $customer->id);

    $stored = DB::table('storefront_customer_sessions')->sole();

    expect($issued->json('expiresAt'))->toBe($current->json('expiresAt'))
        ->and($stored->session_hash)->toBe(hash('sha256', $sessionId))
        ->and($stored->access_token)->not->toBe($token);
});

it('isolates session restoration and revocation by store', function (): void {
    $first = storefrontCustomerSessionStore('first.example.test');
    $second = storefrontCustomerSessionStore('second.example.test');
    $secret = str_repeat('a', 64);
    $otherSecret = str_repeat('b', 64);
    config()->set('services.storefront.bff_secret_hashes', [
        $first->id => hash('sha256', $secret),
        $second->id => hash('sha256', $otherSecret),
    ]);
    $customer = $first->execute(fn (): User => User::factory()->create(['password' => Hash::make('fixture-password')]));
    $session = 'https://api.vendra.test/api/customers/session';
    $backend = ['Origin' => 'https://first.example.test', 'Authorization' => 'Bearer '.$secret];
    $other = ['Origin' => 'https://second.example.test', 'Authorization' => 'Bearer '.$otherSecret];
    $issued = $this->postJson($session, ['email' => $customer->email, 'password' => 'fixture-password'], $backend)
        ->assertCreated();
    $payload = ['sessionId' => $issued->json('sessionId')];

    $this->postJson($session.'/restore', $payload, ['Origin' => $backend['Origin']])->assertUnauthorized();
    $this->postJson($session.'/restore', ['sessionId' => 'invalid'], $backend)->assertUnprocessable();
    $this->postJson($session.'/restore', $payload, $other)->assertUnauthorized();
    $this->deleteJson($session.'/bff', $payload, $other)->assertNoContent();
    $restored = $this->postJson($session.'/restore', $payload, $backend)->assertOk();

    $this->deleteJson($session.'/bff', $payload, $backend)->assertNoContent();
    $this->deleteJson($session.'/bff', $payload, $backend)->assertNoContent();
    $this->postJson($session.'/restore', $payload, $backend)->assertUnauthorized();
    $this->getJson($session, [
        'Origin' => $backend['Origin'],
        'Authorization' => 'Bearer '.$restored->json('accessToken'),
    ])->assertUnauthorized();
    $this->assertDatabaseCount('storefront_customer_sessions', 0);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('rejects expired and revoked sessions and clears their stored credentials', function (bool $changePassword): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $secret = str_repeat('a', 64);
    config()->set("services.storefront.bff_secret_hashes.{$store->id}", hash('sha256', $secret));
    $customer = $store->execute(fn (): User => User::factory()->create(['password' => Hash::make('fixture-password')]));
    $session = 'https://api.vendra.test/api/customers/session';
    $backend = ['Origin' => 'https://first.example.test', 'Authorization' => 'Bearer '.$secret];
    $issued = $this->postJson($session, ['email' => $customer->email, 'password' => 'fixture-password'], $backend)
        ->assertCreated();

    if ($changePassword) {
        resolve(UpdateUserPasswordAction::class)->execute($customer, 'new-fixture-password');
    } else {
        $this->travel(2)->hours();
    }

    $this->postJson($session.'/restore', ['sessionId' => $issued->json('sessionId')], $backend)
        ->assertUnauthorized()
        ->assertJsonMissingPath('accessToken');

    if (! $changePassword) {
        $this->travel(24)->hours();
        $this->artisan('sanctum:prune-expired', ['--hours' => 24])->assertSuccessful();
    }

    $this->assertDatabaseCount('storefront_customer_sessions', 0);
})->with(['expired credential' => false, 'password changed' => true]);

it('refuses browser requests and BFF secrets belonging to the other store', function (): void {
    $first = storefrontCustomerSessionStore('first.example.test');
    $second = storefrontCustomerSessionStore('second.example.test');
    $secret = str_repeat('a', 64);
    config()->set('services.storefront.bff_secret_hashes', [
        $first->id => hash('sha256', $secret),
        $second->id => hash('sha256', str_repeat('b', 64)),
    ]);
    $second->execute(fn (): User => User::factory()->create([
        'email' => 'shopper@example.test',
        'password' => Hash::make('fixture-password'),
    ]));
    $session = 'https://api.vendra.test/api/customers/session';
    $payload = ['email' => 'shopper@example.test', 'password' => 'fixture-password'];

    $this->postJson($session, $payload, ['Origin' => 'https://second.example.test'])->assertUnauthorized();
    $this->postJson($session, $payload, [
        'Origin' => 'https://second.example.test',
        'Authorization' => 'Bearer '.$secret,
    ])->assertUnauthorized();
    $this->postJson($session, $payload, [
        'Referer' => 'https://first.example.test/',
        'Authorization' => 'Bearer '.$secret,
    ])->assertNotFound();
    $this->postJson('http://api.vendra.test/api/customers/session', $payload, [
        'Origin' => 'https://first.example.test',
        'Authorization' => 'Bearer '.$secret,
    ])->assertNotFound();

    config()->set("services.storefront.bff_secret_hashes.{$second->id}", hash('sha256', $secret));
    $this->postJson($session, $payload, [
        'Origin' => 'https://second.example.test',
        'Authorization' => 'Bearer '.$secret,
    ])->assertUnauthorized();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('authenticates managed storefronts using the credential for their running deployment', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $other = storefrontCustomerSessionStore('second.example.test');
    $secret = bin2hex(random_bytes(32));
    $otherSecret = bin2hex(random_bytes(32));
    $manual = bin2hex(random_bytes(32));
    $deployment = StorefrontDeployment::factory()->for($store)->create();
    $otherDeployment = StorefrontDeployment::factory()->for($other)->create();
    $otherDeployment->bff_secret = $otherSecret;
    $otherDeployment->save();
    config()->set('vendra-store.storefront.managed_bff_store_ids', "{$store->id}, {$other->id}");
    config()->set("services.storefront.bff_secret_hashes.{$store->id}", hash('sha256', $manual));
    $url = 'https://api.vendra.test/api/customers/session/restore';
    $headers = ['Origin' => 'https://first.example.test', 'Authorization' => 'Bearer '.$secret];

    // A malformed session ID distinguishes accepted BFF authentication from rejection.
    $this->postJson($url, [], $headers)->assertUnauthorized();

    $deployment->bff_secret = $secret;
    $deployment->save();
    $this->postJson($url, [], $headers)->assertUnprocessable();
    $this->postJson($url, [], [...$headers, 'Origin' => 'https://second.example.test'])->assertUnauthorized();
    $this->postJson($url, [], [
        'Origin' => 'https://second.example.test',
        'Authorization' => 'Bearer '.$otherSecret,
    ])->assertUnprocessable();
    $this->postJson($url, [], [...$headers, 'Authorization' => 'Bearer '.$manual])->assertUnauthorized();

    $deployment->markDesiredState(StorefrontDesiredState::Stopped);
    $this->postJson($url, [], $headers)->assertUnauthorized();
});

it('rate limits repeated authentication for an account after verifying the BFF', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $secret = str_repeat('a', 64);
    config()->set("services.storefront.bff_secret_hashes.{$store->id}", hash('sha256', $secret));
    $session = 'https://api.vendra.test/api/customers/session';
    $headers = ['Origin' => 'https://first.example.test', 'Authorization' => 'Bearer '.$secret];
    $payload = ['email' => 'missing@example.test', 'password' => 'fixture-password'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson($session, $payload, $headers)
            ->assertUnauthorized()
            ->assertJsonPath('message', __('auth.failed'));
    }
    $this->postJson($session, $payload, $headers)->assertTooManyRequests()->assertHeader('Retry-After');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
