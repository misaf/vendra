<?php

declare(strict_types=1);

use App\Actions\IssueStorefrontCustomerTokenAction;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Misaf\VendraPermission\Models\Role;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;
use Misaf\VendraUser\Actions\UpdateUserPasswordAction;
use Misaf\VendraUser\Models\User;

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
    $this->getJson('https://api.vendra.test/api/customers/wishlists', $headers)->assertUnauthorized();
    Auth::forgetGuards();
    $this->deleteJson($session, headers: $headers)->assertNoContent();
    Auth::forgetGuards();
    $this->getJson($session, $headers)->assertUnauthorized();
});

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

it('issues a private customer credential through the trusted storefront backend', function (): void {
    $store = storefrontCustomerSessionStore('first.example.test');
    $secret = str_repeat('a', 64);
    config()->set("services.storefront.bff_secret_hashes.{$store->id}", hash('sha256', $secret));
    $customer = $store->execute(fn (): User => User::factory()->create([
        'email' => 'shopper@example.test',
        'password' => Hash::make(' fixture password '),
    ]));
    $session = 'https://api.vendra.test/api/customers/session';
    $origin = ['Origin' => 'https://first.example.test'];

    $issued = $this->postJson($session, [
        'email' => ' SHOPPER@EXAMPLE.TEST ',
        'password' => ' fixture password ',
    ], [...$origin, 'Authorization' => 'Bearer '.$secret])
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonStructure(['accessToken', 'expiresAt']);

    $token = $issued->json('accessToken');
    $current = $this->getJson($session, [...$origin, 'Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('id', $customer->id);

    expect($issued->json('expiresAt'))->toBe($current->json('expiresAt'));
});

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
