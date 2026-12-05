<?php

declare(strict_types=1);

namespace Misaf\VendraCart\Data;

use Illuminate\Support\Carbon;

final readonly class IssuedCartHandoff
{
    public function __construct(public string $token, public Carbon $expiresAt) {}
}
