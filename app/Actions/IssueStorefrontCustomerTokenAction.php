<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;
use Misaf\VendraUser\Models\User;

final class IssueStorefrontCustomerTokenAction
{
    public function execute(User $customer, string $password, Carbon $expiresAt): NewAccessToken
    {
        throw_unless($expiresAt->isFuture(), InvalidArgumentException::class, 'A storefront credential must expire in the future.');

        return DB::transaction(function () use ($customer, $password, $expiresAt): NewAccessToken {
            $locked = User::query()->lockForUpdate()->find($customer->getKey());

            throw_unless($locked instanceof User
                && Hash::check($password, $locked->getAuthPassword())
                && $locked->mayUseStorefrontSession(), AuthenticationException::class);

            return $locked->createToken(User::STOREFRONT_SESSION_TOKEN, [User::STOREFRONT_SESSION_ABILITY], $expiresAt);
        });
    }
}
