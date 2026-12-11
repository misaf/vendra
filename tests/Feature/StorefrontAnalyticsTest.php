<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StoreDomain;

beforeEach(function (): void {
    config()->set('app.url', 'https://vendra.test');
    config()->set('vendra-tenant.central_host', 'vendra.test');
});

function storefrontAnalyticsStore(string $domain): Store
{
    $store = Store::factory()->active()->create();
    StoreDomain::factory()->for($store)->create(['name' => $domain, 'active' => true]);
    forgetCurrentTestTenant();

    return $store;
}

/** @return array<string, mixed> */
function storefrontPageView(): array
{
    return [
        'event' => 'page_view',
        'at' => '2026-12-05T05:30:00.123Z',
        'language' => 'fa-IR',
        'currency' => 'IRR',
        'page_type' => 'home',
        'page_path' => '/fa/',
        'source' => 'newsletter',
        'referrer_host' => 'example.com',
    ];
}

it('records beacon and fetch batches against the origin storefront', function (): void {
    $first = storefrontAnalyticsStore('first.example.com');
    $second = storefrontAnalyticsStore('second.example.com');
    $url = 'https://api.vendra.test/api/storefront/analytics';
    $purchase = [
        'event' => 'purchase',
        'at' => '2026-12-05T05:32:00.567Z',
        'language' => 'en',
        'currency' => 'USD',
        'transaction_id' => 'ORD-EXAMPLE',
        'value' => 28.5,
        'items' => [['item_id' => 'rose-1', 'price' => 28.5, 'quantity' => 1]],
        'campaign' => 'winter',
    ];

    $this->call('POST', $url, server: [
        'HTTP_ORIGIN' => 'https://first.example.com',
        'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
    ], content: json_encode(['events' => [storefrontPageView(), $purchase]], JSON_THROW_ON_ERROR))
        ->assertNoContent();

    $this->postJson($url, ['events' => [storefrontPageView()]], ['Origin' => 'https://second.example.com'])
        ->assertNoContent();

    $rows = DB::table('storefront_analytics_events')->orderBy('id')->get();
    expect($rows->pluck('store_id')->all())->toBe([$first->id, $first->id, $second->id])
        ->and($rows->pluck('event')->all())->toBe(['page_view', 'purchase', 'page_view'])
        ->and(json_decode(Arr::get($rows, 1)->parameters, true))->toEqual(collect($purchase)->except(['event', 'at'])->all());
});

it('rejects invalid beacon bodies and unsupported media types', function (string $contentType, string $body, int $status): void {
    storefrontAnalyticsStore('first.example.com');

    $this->call('POST', 'https://api.vendra.test/api/storefront/analytics', server: [
        'HTTP_ORIGIN' => 'https://first.example.com',
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => $contentType,
    ], content: $body)->assertStatus($status);

    $this->assertDatabaseCount('storefront_analytics_events', 0);
})->with([
    '422 for malformed beacon JSON' => ['text/plain;charset=UTF-8', '{"events":', 422],
    '413 for an oversized beacon' => ['text/plain;charset=UTF-8', str_repeat(' ', 65537), 413],
    '415 for an unsupported media type' => ['application/octet-stream', '{"events":[]}', 415],
]);

it('rejects events outside the public analytics contract', function (array $replacement): void {
    storefrontAnalyticsStore('first.example.com');

    $this->postJson('https://api.vendra.test/api/storefront/analytics', [
        'events' => [[...storefrontPageView(), ...$replacement]],
    ], ['Origin' => 'https://first.example.com'])->assertUnprocessable();

    $this->assertDatabaseCount('storefront_analytics_events', 0);
})->with([
    'unknown event' => [['event' => 'unknown']],
    'invalid currency' => [['currency' => 'ZZZ']],
    'invalid time' => [['at' => 'not-a-date']],
    'private contact fields' => [['email' => 'customer@example.com']],
    'personal search term' => [['event' => 'search', 'search_term' => 'customer@example.com']],
    'invalid referrer' => [['referrer_host' => 'example.com/private']],
    'private card message' => [['card_message' => 'private']],
]);

it('requires a transaction ID on a purchase event', function (): void {
    storefrontAnalyticsStore('first.example.com');

    $this->postJson('https://api.vendra.test/api/storefront/analytics', [
        'events' => [[
            'event' => 'purchase',
            'at' => '2026-12-05T05:30:00.123Z',
            'language' => 'en',
            'currency' => 'USD',
            'value' => 28.5,
        ]],
    ], ['Origin' => 'https://first.example.com'])->assertUnprocessable()
        ->assertJsonValidationErrors('payload.events.0.transaction_id');

    $this->assertDatabaseCount('storefront_analytics_events', 0);
});

it('rejects oversized batches and does not record cross-tenant origin requests', function (): void {
    storefrontAnalyticsStore('first.example.com');
    storefrontAnalyticsStore('second.example.com');
    $url = 'https://api.vendra.test/api/storefront/analytics';
    $headers = ['Origin' => 'https://first.example.com'];

    $this->postJson($url, ['events' => array_fill(0, 21, storefrontPageView())], $headers)
        ->assertUnprocessable();

    $this->postJson($url, ['events' => [[...storefrontPageView(), 'campaign' => str_repeat('a', 65536)]]], $headers)
        ->assertStatus(413);

    $this->postJson('https://second.example.com/api/storefront/analytics', ['events' => [storefrontPageView()]], $headers)
        ->assertNotFound();

    $this->postJson($url, ['events' => [storefrontPageView()]], ['Origin' => 'https://unregistered.example.com'])
        ->assertNotFound();

    $this->assertDatabaseCount('storefront_analytics_events', 0);
});
