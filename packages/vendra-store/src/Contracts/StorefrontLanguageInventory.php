<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Contracts;

use Misaf\VendraStore\Models\Store;

interface StorefrontLanguageInventory
{
    /** @return list<string> */
    public function available(?Store $store): array;

    /** @param list<string> $locales */
    public function initialize(Store $store, array $locales): void;
}
