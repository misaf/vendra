<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\IssueStorefrontCustomerTokenAction;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use Misaf\VendraUser\Support\UserRules;

final class IssueStorefrontCustomerSessionController
{
    public function __invoke(Request $request, IssueStorefrontCustomerTokenAction $issue): JsonResponse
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
            return $this->reply(['message' => __('auth.failed')], 401);
        }

        if (! $request->isJson()) {
            return $this->reply([], 415);
        }

        $validator = Validator::make($request->json()->all(), [
            'email' => ['required', 'string', 'max:255', ...UserRules::email()],
            'password' => ['required', 'string', 'max:1024', 'not_regex:/\x00/'],
        ]);

        if ($validator->fails()) {
            return $this->reply(['errors' => $validator->errors()->toArray()], 422);
        }

        $email = Str::lower($validator->safe()->string('email')->toString());
        $password = $validator->safe()->string('password')->toString();
        $limitKey = 'storefront:issue:'.$tenantId.':'.hash('sha256', $email);

        $response = RateLimiter::attempt($limitKey, 5, function () use ($issue, $email, $password): JsonResponse {
            $expiresAt = now()->addHour();

            try {
                $issued = $issue->execute($email, $password, $expiresAt);
            } catch (AuthenticationException) {
                return $this->reply(['message' => __('auth.failed')], 401);
            }

            return $this->reply([
                'accessToken' => $issued->plainTextToken,
                'expiresAt' => $expiresAt->toIso8601String(),
            ], 201);
        });

        if ($response instanceof JsonResponse) {
            return $response;
        }

        return $this->reply([], 429)->header('Retry-After', (string) RateLimiter::availableIn($limitKey));
    }

    /** @param array<string, mixed> $body */
    private function reply(array $body, int $status): JsonResponse
    {
        return response()->json($body, $status, headers: ['Cache-Control' => 'private, no-store']);
    }
}
