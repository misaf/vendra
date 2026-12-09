<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraSupport\Contracts\TenantResolver;

final class RecordTenantQueueContext implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $resultKey) {}

    public function handle(TenantResolver $tenants): void
    {
        Cache::put($this->resultKey, [
            'tenant' => $tenants->currentId(),
            'products' => Product::query()->pluck('id')->all(),
        ], now()->addMinute());
    }
}
