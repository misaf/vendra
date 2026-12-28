<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Contracts;

interface StorefrontCommerceOperations
{
    /** @return list<string> */
    public function available(): array;
}
