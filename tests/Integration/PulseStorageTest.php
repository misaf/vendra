<?php

declare(strict_types=1);

use Carbon\CarbonInterval;
use Laravel\Pulse\Contracts\Storage;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Value;

it('upserts Pulse values and reads aggregates by key on MySQL', function (): void {
    $this->freezeTime();
    $timestamp = now()->timestamp;
    $storage = resolve(Storage::class);

    foreach (['starting', 'ready'] as $state) {
        $storage->store(collect([
            (new Entry($timestamp, 'checkout', 'store-1'))->count(),
            new Value($timestamp, 'checkout', 'store-1', $state),
        ]));
    }

    $values = $storage->values('checkout');
    $aggregates = $storage->aggregate('checkout', 'count', CarbonInterval::hour());

    expect($values)->toHaveCount(1)
        ->and($values->get('store-1')?->value)->toBe('ready')
        ->and($aggregates)->toHaveCount(1)
        ->and($aggregates->first()?->key)->toBe('store-1')
        ->and((int) $aggregates->first()?->count)->toBe(2);
});
