<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateStorefrontCustomerSessionAction;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use Misaf\VendraUser\Support\UserRules;

final class IssueStorefrontCustomerSessionController
{
    public function __invoke(Request $request, CreateStorefrontCustomerSessionAction $issue): JsonResponse
    {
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
        $limitKey = 'storefront:issue:'.TenantAwareness::currentId().':'.hash('sha256', $email);

        $response = RateLimiter::attempt($limitKey, 5, function () use ($issue, $email, $password): JsonResponse {
            try {
                return $this->reply($issue->execute($email, $password), 201);
            } catch (AuthenticationException) {
                return $this->reply(['message' => __('auth.failed')], 401);
            }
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
