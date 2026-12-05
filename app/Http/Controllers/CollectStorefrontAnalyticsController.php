<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CollectStorefrontAnalyticsRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Misaf\VendraStore\Actions\RecordStorefrontAnalyticsAction;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Services\StoreDomainFinder;
use Misaf\VendraSupport\Contracts\TenantResolver;

final readonly class CollectStorefrontAnalyticsController
{
    public function __construct(
        private StoreDomainFinder $domains,
        private TenantResolver $tenants,
        private RecordStorefrontAnalyticsAction $record,
    ) {}

    public function __invoke(CollectStorefrontAnalyticsRequest $request): Response
    {
        $origin = $request->headers->get('Origin');
        $store = $this->tenants->current();
        $originStore = is_string($origin) ? $this->domains->findForOrigin($origin) : null;

        abort_unless($store instanceof Store && $originStore instanceof Store && $store->is($originStore), 404);

        $events = Arr::array($request->validated(), 'payload.events');
        $this->record->execute($store, array_filter($events, is_array(...)));

        return response()->noContent();
    }
}
