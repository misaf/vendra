<?php

declare(strict_types=1);

use App\Settings\GeneralSettings;
use Illuminate\Support\Arr;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;

it('returns only the active storefront tenant seal URLs', function (): void {
    config()->set('app.url', 'https://vendra.test');
    config()->set('vendra-tenant.central_host', 'vendra.test');
    $first = Store::factory()->active()->create();
    $second = Store::factory()->active()->create();
    $unconfigured = Store::factory()->active()->create();
    StoreDomain::factory()->for($first)->create(['name' => 'first.example.com', 'active' => true]);
    StoreDomain::factory()->for($second)->create(['name' => 'second.example.com', 'active' => true]);
    StoreDomain::factory()->for($unconfigured)->create(['name' => 'unconfigured.example.com', 'active' => true]);

    $seal = [
        'kind' => 'enamad',
        'verificationUrl' => 'https://provider.example.com/verify?id=7&signature=AB%2FC',
        'imageUrl' => 'https://provider.example.com/image?id=7&size=100',
    ];
    $otherSeal = [...$seal, 'verificationUrl' => 'https://provider.example.com/verify?id=99'];

    $first->execute(fn () => resolve(GeneralSettings::class)->fill(['trustSeals' => [$seal]])->save());
    $second->execute(fn () => resolve(GeneralSettings::class)->fill(['trustSeals' => [$otherSeal]])->save());
    forgetCurrentTestTenant();

    $url = 'https://api.vendra.test/api/storefront/settings';
    $headers = ['Accept' => 'application/ld+json'];

    $this->getJson($url, [...$headers, 'Origin' => 'https://first.example.com'])
        ->assertOk()
        ->assertJsonCount(1, 'trustSeals')
        ->assertJsonPath('trustSeals.0.kind', Arr::get($seal, 'kind'))
        ->assertJsonPath('trustSeals.0.verificationUrl', Arr::get($seal, 'verificationUrl'))
        ->assertJsonPath('trustSeals.0.imageUrl', Arr::get($seal, 'imageUrl'));

    $this->getJson($url, [...$headers, 'Origin' => 'https://second.example.com'])
        ->assertOk()
        ->assertJsonCount(1, 'trustSeals')
        ->assertJsonPath('trustSeals.0.verificationUrl', Arr::get($otherSeal, 'verificationUrl'));

    $this->getJson($url, [...$headers, 'Origin' => 'https://unconfigured.example.com'])
        ->assertOk()
        ->assertJsonPath('trustSeals', []);

    $this->getJson($url, [...$headers, 'Origin' => 'https://unregistered.example.com'])
        ->assertNotFound();
});
