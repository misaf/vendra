<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Support;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Misaf\VendraStore\Contracts\StorefrontLanguageInventory;
use Misaf\VendraStore\Models\Store;

final class StorefrontLocalePolicy
{
    /** @var list<string> */
    public const array SUPPORTED = ['en', 'fa', 'ar'];

    /** @return list<string> */
    public static function available(?Store $store): array
    {
        $locales = app()->bound(StorefrontLanguageInventory::class)
            ? resolve(StorefrontLanguageInventory::class)->available($store)
            : self::SUPPORTED;

        return array_values(array_intersect($locales, self::SUPPORTED));
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array{defaultLocale: string, enabledLocales: list<string>, multilingual: bool}
     */
    public static function fromForm(array $form, ?Store $store = null): array
    {
        $available = self::available($store);
        $default = $form['storefront_default_locale'] ?? ($available[0] ?? null);
        $multilingual = $form['storefront_multilingual'] ?? false;
        $enabled = $form['storefront_enabled_locales'] ?? [$default];
        if ($multilingual === true && ! array_key_exists('storefront_enabled_locales', $form)) {
            $enabled = [];
        }

        try {
            $policy = self::validate(['defaultLocale' => $default, 'enabledLocales' => $enabled, 'multilingual' => $multilingual]);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.storefront_default_locale' => $exception->getMessage()]);
        }

        if (array_diff($policy['enabledLocales'], $available) !== []) {
            throw ValidationException::withMessages(['data.storefront_default_locale' => __('vendra-store::attributes.storefront_locale_invalid')]);
        }

        return $policy;
    }

    /**
     * @param  array<string, mixed>  $form
     * @param  array{defaultLocale: string, enabledLocales: list<string>, multilingual: bool}  $policy
     * @return array<string, string>
     */
    public static function creationNames(array $form, array $policy, ?string $storeName = null): array
    {
        $names = [];
        foreach ($policy['enabledLocales'] as $locale) {
            $name = $form['storefront_name_'.$locale] ?? ($policy['multilingual'] ? null : $storeName);
            if ($name === null && ! $policy['multilingual'] && $storeName === null) {
                continue;
            }

            if (! is_string($name) || blank($name) || mb_strlen($name) > 255) {
                throw ValidationException::withMessages(['data.storefront_name_'.$locale => __('validation.required', ['attribute' => $locale])]);
            }
            $names[$locale] = $name;
        }

        return $names;
    }

    /** @return array{defaultLocale: string, enabledLocales: list<string>, multilingual: bool} */
    public static function validate(mixed $value): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException(__('vendra-store::attributes.storefront_locale_invalid'));
        }

        $default = $value['defaultLocale'] ?? null;
        $enabled = $value['enabledLocales'] ?? null;
        $multilingual = $value['multilingual'] ?? null;

        if (! is_string($default) || ! is_array($enabled) || ! array_is_list($enabled) || $enabled === [] || ! is_bool($multilingual)) {
            throw new InvalidArgumentException(__('vendra-store::attributes.storefront_locale_invalid'));
        }

        foreach ($enabled as $locale) {
            if (! is_string($locale) || ! in_array($locale, self::SUPPORTED, true)) {
                throw new InvalidArgumentException(__('vendra-store::attributes.storefront_locale_invalid'));
            }
        }

        if (count(array_unique($enabled)) !== count($enabled) || ! in_array($default, $enabled, true) || $multilingual !== (count($enabled) > 1)) {
            throw new InvalidArgumentException(__('vendra-store::attributes.storefront_locale_invalid'));
        }

        return ['defaultLocale' => $default, 'enabledLocales' => $enabled, 'multilingual' => $multilingual];
    }
}
