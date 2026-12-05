<?php

declare(strict_types=1);

namespace Misaf\VendraCart\Actions;

use Misaf\VendraCart\Data\IssuedCartHandoff;
use Misaf\VendraCart\Models\CartHandoff;

final class IssueCartHandoffAction
{
    /** @param  list<array{productId: int, quantity: int}>  $lines */
    public function execute(array $lines, string $currencyCode): IssuedCartHandoff
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addMinutes(15);

        CartHandoff::query()->create([
            'token_hash' => hash('sha256', $token),
            'currency_code' => $currencyCode,
            'lines' => $lines,
            'expires_at' => $expiresAt,
        ]);

        return new IssuedCartHandoff($token, $expiresAt);
    }
}
