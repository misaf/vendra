<?php

declare(strict_types=1);

use App\Http\Middleware\AddRequestContext;
use App\Http\Middleware\HandleStorefrontCors;
use App\Http\Middleware\ResolveApiTenant;
use App\Http\Middleware\SecureMcpTransport;
use App\Http\Middleware\UseRequestUrl;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // CORS runs first so preflight requests are answered before routing.
        $middleware->prepend([
            HandleStorefrontCors::class,
            AddRequestContext::class,
            UseRequestUrl::class,
        ]);
        $middleware->append(SecureMcpTransport::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, ResolveApiTenant::class);

        // Trust the TLS-terminating proxy, the only peer that can reach the app.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->preventRequestForgery(except: [
            '/webhooks/coinpayments',
            '/webhooks/resend',
            '*/oauth/callback/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

$app->beforeBootstrapping(BootProviders::class, function (Application $app): void {
    if ($app->runningInConsole()) {
        return;
    }

    // Spatie selects the tenant during provider boot to load its route cache.
    // Apply proxy trust before tenant switching captures the request origin.
    $app->make(TrustProxies::class)->handle($app->make(Request::class), static fn () => null);
});

return $app;
