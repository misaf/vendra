<?php

declare(strict_types=1);

use App\Http\Controllers\CollectStorefrontAnalyticsController;
use App\Http\Controllers\IssueStorefrontCustomerSessionController;
use App\Http\Controllers\StoredStorefrontCustomerSessionController;
use App\Http\Controllers\StorefrontCustomerSessionController;
use App\Http\Controllers\StorefrontOrderingController;
use App\Http\Middleware\AuthenticateStorefrontBackend;
use App\Http\Middleware\ResolveApiTenant;
use Illuminate\Support\Facades\Route;

Route::post('/storefront/analytics', CollectStorefrontAnalyticsController::class)
    ->middleware([ResolveApiTenant::class, 'throttle:60,1']);

Route::middleware([ResolveApiTenant::class.':storefront-backend', AuthenticateStorefrontBackend::class])
    ->name('storefront.customer-session.')
    ->group(function (): void {
        Route::post('/customers/session', IssueStorefrontCustomerSessionController::class)
            ->middleware('throttle:60,1,storefront-customer-issue:')
            ->name('issue');
        Route::post('/customers/session/restore', [StoredStorefrontCustomerSessionController::class, 'show'])->name('restore');
        Route::delete('/customers/session/bff', [StoredStorefrontCustomerSessionController::class, 'destroy'])->name('revoke');
    });

Route::middleware([ResolveApiTenant::class, 'auth:sanctum', 'throttle:60,1'])
    ->controller(StorefrontCustomerSessionController::class)
    ->name('storefront.customer-session.')
    ->group(function (): void {
        Route::get('/customers/session', 'show')->name('show');
        Route::delete('/customers/session', 'destroy')->name('destroy');
    });

Route::middleware([ResolveApiTenant::class.':storefront-backend', 'auth:sanctum', 'throttle:60,1'])
    ->controller(StorefrontOrderingController::class)
    ->name('storefront.ordering.')
    ->group(function (): void {
        Route::get('/storefront/bag', 'show')->name('show');
        Route::put('/storefront/bag', 'update')->name('update');
        Route::post('/storefront/checkout/review', 'create')->name('review');
        Route::post('/storefront/checkout', 'store')->middleware('throttle:20,1')->name('place');
    });
