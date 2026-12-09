<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraStore\Models\Store;
use Tests\Support\RecordTenantQueueContext;

it('restores tenant database and cache isolation for jobs on the same Redis worker after commit', function (): void {
    $firstStore = Store::factory()->active()->createOne();
    $secondStore = Store::factory()->active()->createOne();
    $queueName = 'integration-'.Str::uuid();
    $resultKey = 'queue-context-'.$queueName;
    $queue = Queue::connection('redis');

    $products = DB::transaction(function () use ($firstStore, $secondStore, $queueName, $queue, $resultKey): array {
        $products = [];

        foreach ([$firstStore, $secondStore] as $store) {
            $products[] = $store->execute(function () use ($queueName, $resultKey): Product {
                $product = Product::factory()->createOne();
                Bus::dispatch(new RecordTenantQueueContext($resultKey)->onQueue($queueName));

                return $product;
            });
        }

        expect($queue->size($queueName))->toBe(0);

        return $products;
    });

    expect($queue->size($queueName))->toBe(2)
        ->and(Cache::get($resultKey))->toBeNull();

    $this->phpProcess(['artisan', 'queue:work', 'redis', '--queue='.$queueName, '--stop-when-empty', '--sleep=0', '--tries=1', '--timeout=10', '--no-interaction'])
        ->mustRun();

    expect($firstStore->execute(fn (): mixed => Cache::pull($resultKey)))
        ->toBe(['tenant' => $firstStore->id, 'products' => [Arr::get($products, 0)->id]])
        ->and($secondStore->execute(fn (): mixed => Cache::pull($resultKey)))
        ->toBe(['tenant' => $secondStore->id, 'products' => [Arr::get($products, 1)->id]])
        ->and(Cache::get($resultKey))->toBeNull()
        ->and($queue->size($queueName))->toBe(0);
});
