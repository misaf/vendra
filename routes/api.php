<?php

declare(strict_types=1);

use App\Http\Controllers\CollectStorefrontAnalyticsController;
use App\Http\Middleware\ResolveApiTenant;
use Illuminate\Support\Facades\Route;

Route::post('/storefront/analytics', CollectStorefrontAnalyticsController::class)
    ->middleware([ResolveApiTenant::class, 'throttle:60,1']);
