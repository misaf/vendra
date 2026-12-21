<?php

declare(strict_types=1);

namespace Misaf\VendraOrderApi\Exceptions;

use RuntimeException;

final class CheckoutRefused extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
