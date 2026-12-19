<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;
use Misaf\VendraUser\Models\User;

final class StorefrontCustomerSessionController
{
    public function show(Request $request): JsonResponse
    {
        [$customer, $token] = $this->session($request);

        return response()->json([
            'id' => $customer->id,
            'email' => $customer->email,
            'expiresAt' => $token->expires_at?->toIso8601String(),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function destroy(Request $request): Response
    {
        [, $token] = $this->session($request);
        $token->delete();

        return response()->noContent(headers: ['Cache-Control' => 'private, no-store']);
    }

    /** @return array{User, PersonalAccessToken} */
    private function session(Request $request): array
    {
        $customer = $request->user();
        $token = $request->attributes->get(PersonalAccessToken::class);

        abort_unless($customer instanceof User && $token instanceof PersonalAccessToken, 401);

        return [$customer, $token];
    }
}
