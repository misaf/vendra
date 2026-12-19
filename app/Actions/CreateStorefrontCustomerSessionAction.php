<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\StorefrontCustomerSession;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use SensitiveParameter;

final readonly class CreateStorefrontCustomerSessionAction
{
    public function __construct(private IssueStorefrontCustomerTokenAction $issue) {}

    /** @return array{sessionId: string, expiresAt: string} */
    public function execute(string $email, #[SensitiveParameter] string $password): array
    {
        $storeId = TenantAwareness::currentId();

        throw_if($storeId === null, AuthenticationException::class);

        return DB::transaction(function () use ($storeId, $email, $password): array {
            $expiresAt = now()->addHour();
            $issued = $this->issue->execute($email, $password, $expiresAt);
            $sessionId = bin2hex(random_bytes(32));

            StorefrontCustomerSession::query()->create([
                'store_id' => $storeId,
                'personal_access_token_id' => $issued->accessToken->getKey(),
                'session_hash' => hash('sha256', $sessionId),
                'access_token' => $issued->plainTextToken,
            ]);

            return ['sessionId' => $sessionId, 'expiresAt' => $expiresAt->toIso8601String()];
        });
    }
}
