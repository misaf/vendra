<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Misaf\VendraLocalization\Contracts\LocaleResolver;
use Misaf\VendraLocalization\Contracts\ProvidesVaryHeaders;

final class StorefrontOrderLocaleResolver implements LocaleResolver, ProvidesVaryHeaders
{
    public function resolve(Request $request): string
    {
        $tenantLocale = app()->getLocale();
        $supported = array_filter(Config::array('vendra-localization.supported_locales', []), is_string(...));

        // Symfony returns the first supported locale when no requested language matches.
        return $request->getPreferredLanguage(array_unique([$tenantLocale, ...$supported])) ?? $tenantLocale;
    }

    public function varyHeaders(): array
    {
        return ['Accept-Language'];
    }
}
