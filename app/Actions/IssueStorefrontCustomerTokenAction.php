<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;
use Misaf\VendraSupport\Tenancy\TenantAwareness;
use Misaf\VendraUser\Models\User;
use SensitiveParameter;

final class IssueStorefrontCustomerTokenAction
{
    public function execute(string $email, #[SensitiveParameter] string $password, Carbon $expiresAt): NewAccessToken
    {
        throw_unless($expiresAt->isFuture(), InvalidArgumentException::class, 'A storefront credential must expire in the future.');
        throw_if(TenantAwareness::currentId() === null, AuthenticationException::class);

        return new Timebox()->call(fn (): NewAccessToken => DB::transaction(function () use ($email, $password, $expiresAt): NewAccessToken {
            $customer = TenantAwareness::constrainToCurrentTenant(User::query())
                ->identifiedBy(email: $email)
                ->lockForUpdate()
                ->first();

            if (! $customer instanceof User) {
                Hash::make('storefront-unknown-customer');

                throw new AuthenticationException;
            }

            throw_unless(Hash::check($password, $customer->getAuthPassword())
                && $customer->mayUseStorefrontSession(), AuthenticationException::class);

            return $customer->createToken(User::STOREFRONT_SESSION_TOKEN, [User::STOREFRONT_SESSION_ABILITY], $expiresAt);
        }), 300_000);
    }
}
