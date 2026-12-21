<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Support\StorefrontSettings;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateStorefrontBackend
{
    public function __construct(private readonly StorefrontSettings $settings) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = TenantAwareness::currentId();
        $secret = $request->bearerToken();

        if ($tenantId === null
            || count($request->headers->all('Authorization')) !== 1
            || $secret === null
            || preg_match('/\A[0-9a-f]{64}\z/', $secret) !== 1
            || ! $this->matches($tenantId, $secret)) {
            return response()->json(['message' => __('auth.failed')], 401, headers: ['Cache-Control' => 'private, no-store']);
        }

        return $next($request);
    }

    private function matches(int $storeId, #[SensitiveParameter] string $secret): bool
    {
        if ($this->settings->managesBffSecret($storeId)) {
            $deployment = StorefrontDeployment::query()->desiredRunning()->where('store_id', $storeId)->first(['bff_secret']);
            $managedSecret = $deployment?->bff_secret;

            return $managedSecret !== null && hash_equals($managedSecret, $secret);
        }

        $configuredHashes = Config::get('services.storefront.bff_secret_hashes');
        $hashes = is_array($configuredHashes) ? $configuredHashes : [];
        $secretHash = $hashes[$storeId] ?? null;

        return is_string($secretHash)
            && hash_equals($secretHash, hash('sha256', $secret))
            && count(array_keys($hashes, $secretHash, true)) === 1;
    }
}
