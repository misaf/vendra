<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateStorefrontBackend
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = TenantAwareness::currentId();
        $configuredHashes = Config::get('services.storefront.bff_secret_hashes');
        $hashes = is_array($configuredHashes) ? $configuredHashes : [];
        $secretHash = $tenantId === null ? null : ($hashes[$tenantId] ?? null);
        $secret = $request->bearerToken();

        if (! is_string($secretHash)
            || count($request->headers->all('Authorization')) !== 1
            || $secret === null
            || preg_match('/\A[0-9a-f]{64}\z/', $secret) !== 1
            || ! hash_equals($secretHash, hash('sha256', $secret))
            || count(array_keys($hashes, $secretHash, true)) !== 1) {
            return response()->json(['message' => __('auth.failed')], 401, headers: ['Cache-Control' => 'private, no-store']);
        }

        return $next($request);
    }
}
