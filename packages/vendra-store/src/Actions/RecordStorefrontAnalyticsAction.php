<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Misaf\VendraStore\Models\Store;

final class RecordStorefrontAnalyticsAction
{
    /**
     * @param  array<array<array-key, mixed>>  $events
     */
    public function execute(Store $store, array $events): void
    {
        $receivedAt = Date::now()->utc();

        $rows = array_map(static fn (array $event): array => [
            'store_id' => $store->getKey(),
            'event' => Arr::string($event, 'event'),
            'occurred_at' => Date::parse(Arr::string($event, 'at'), 'UTC'),
            'received_at' => $receivedAt,
            'parameters' => json_encode(Arr::except($event, ['event', 'at']), JSON_THROW_ON_ERROR),
        ], $events);

        DB::table('storefront_analytics_events')->insert($rows);
    }
}
