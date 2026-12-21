<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\StorefrontCustomerSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\PersonalAccessToken;
use Misaf\VendraUser\Models\User;

final class StoredStorefrontCustomerSessionController
{
    public function show(Request $request): JsonResponse
    {
        $session = StorefrontCustomerSession::query()
            ->forStorefrontSession($this->sessionId($request))
            ->with('credential.tokenable')
            ->first();
        $credential = $session?->credential;
        $customer = $credential?->tokenable;
        $expiration = Config::get('sanctum.expiration');

        if ($session === null || ! $credential instanceof PersonalAccessToken
            || $credential->expires_at?->isFuture() !== true
            || (is_numeric($expiration) && $expiration > 0 && $credential->created_at?->gt(now()->subMinutes((int) $expiration)) !== true)
            || ! $customer instanceof User || ! $customer->mayUseStorefrontSession()) {
            return response()->json([], 401, headers: ['Cache-Control' => 'private, no-store']);
        }

        return response()->json([
            'accessToken' => $session->access_token,
            'expiresAt' => $credential->expires_at->toIso8601String(),
            'customer' => ['id' => $customer->id, 'email' => $customer->email],
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function destroy(Request $request): Response
    {
        PersonalAccessToken::query()->whereIn('id', StorefrontCustomerSession::query()
            ->forStorefrontSession($this->sessionId($request))
            ->select('personal_access_token_id'))->delete();

        return response()->noContent(headers: ['Cache-Control' => 'private, no-store']);
    }

    private function sessionId(Request $request): string
    {
        $id = $request->isJson() ? $request->json('sessionId') : null;

        abort_unless(is_string($id) && preg_match('/\A[0-9a-f]{64}\z/', $id) === 1, 422);

        return $id;
    }
}
