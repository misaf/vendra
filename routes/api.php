<?php

declare(strict_types=1);

use App\Http\Controllers\CollectStorefrontAnalyticsController;
use App\Http\Controllers\StorefrontCustomerSessionController;
use App\Http\Middleware\ResolveApiTenant;
use Illuminate\Support\Facades\Route;

Route::post('/storefront/analytics', CollectStorefrontAnalyticsController::class)
    ->middleware([ResolveApiTenant::class, 'throttle:60,1']);

Route::middleware([ResolveApiTenant::class, 'auth:sanctum', 'throttle:60,1'])
    ->controller(StorefrontCustomerSessionController::class)
    ->name('storefront.customer-session.')
    ->group(function (): void {
        Route::get('/customers/session', 'show')->name('show');
        Route::delete('/customers/session', 'destroy')->name('destroy');
    });
