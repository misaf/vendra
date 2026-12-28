<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Misaf\VendraLanguage\Models\Language;
use Misaf\VendraLanguage\Support\Locales;
use Misaf\VendraStore\Contracts\StorefrontLanguageInventory as Inventory;
use Misaf\VendraStore\Models\Store;

final class StorefrontLanguageInventory implements Inventory
{
    public function available(?Store $store): array
    {
        if (! $store instanceof Store) {
            return Locales::configured();
        }

        $locales = $store->execute(fn (): array => Language::query()->active()->orderByDesc('is_default')->ordered()->pluck('locale')->all());

        return is_array($locales) ? array_values(array_filter($locales, is_string(...))) : [];
    }

    public static function guardRemoval(Language $language): void
    {
        if ($language->tenant_id === null) {
            return;
        }

        $deployment = Store::query()->find($language->tenant_id)?->storefrontDeployment()->first();
        $enabled = Arr::array($deployment->configuration ?? [], 'localization.enabledLocales', []);
        if (in_array($language->getOriginal('locale'), $enabled, true)) {
            throw ValidationException::withMessages(['data.locale' => __('vendra-store::attributes.storefront_locale_in_use')]);
        }
    }

    public function initialize(Store $store, array $locales): void
    {
        $store->execute(function () use ($locales): void {
            if (Language::query()->exists()) {
                return;
            }

            foreach ($locales as $locale) {
                Language::query()->create(['locale' => $locale]);
            }
        });
    }
}
