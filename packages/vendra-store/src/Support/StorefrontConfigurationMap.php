<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Support;

use Illuminate\Support\Arr;
use Misaf\VendraSupport\Capabilities\CurrencyIntegration;

/**
 * A test asserts every mapped field still exists in the Filament schema.
 */
final class StorefrontConfigurationMap
{
    /**
     * @var array<string, string>
     */
    public const array FIELDS = [
        'storefront_name_en' => 'name.en',
        'storefront_name_fa' => 'name.fa',
        'storefront_business_type' => 'businessType',
        'storefront_price_currency' => 'priceCurrency',
        'storefront_og_image' => 'ogImage',
        'storefront_locality' => 'address.locality',
        'storefront_country' => 'address.country',
        'storefront_mobile_phone' => 'contact.mobilePhone',
        'storefront_office_phone' => 'contact.officePhone',
        'storefront_contact_email' => 'contact.email',
        'storefront_hours_open' => 'contact.hoursOpen',
        'storefront_hours_close' => 'contact.hoursClose',
        'storefront_map_query' => 'contact.mapQuery',
        'storefront_whatsapp_phone' => 'social.whatsappPhone',
        'storefront_telegram_username' => 'social.telegramUsername',
        'storefront_instagram_username' => 'social.instagramUsername',
    ];

    /** @var array<string, string> */
    public const array COMMERCE_FIELDS = [
        'storefront_ordering_enabled' => 'orderingEnabled',
        'storefront_order_history_enabled' => 'orderHistoryEnabled',
        'storefront_wishlist_enabled' => 'wishlistEnabled',
    ];

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, bool>
     */
    public static function commerceIntent(array $form, bool $includeDefaults = false): array
    {
        $intent = [];

        foreach (self::COMMERCE_FIELDS as $field => $key) {
            if ($includeDefaults || array_key_exists($field, $form)) {
                $intent[$key] = ($form[$field] ?? false) === true;
            }
        }

        return $intent;
    }

    /**
     * The store names its storefront through the admin's per-locale `storefront_name` instead,
     * and its price currency follows the store's default currency.
     *
     * @var list<string>
     */
    public const array EDITABLE_FIELDS = [
        'storefront_og_image', 'storefront_locality', 'storefront_country', 'storefront_mobile_phone', 'storefront_office_phone',
        'storefront_contact_email', 'storefront_hours_open', 'storefront_hours_close',
        'storefront_map_query', 'storefront_whatsapp_phone', 'storefront_telegram_username',
        'storefront_instagram_username',
    ];

    /** @var array<string, list<string>> */
    public const array PUBLIC_PROFILE_FIELDS = [
        'address' => ['locality', 'country'],
        'contact' => ['mobilePhone', 'officePhone', 'email', 'hoursOpen', 'hoursClose', 'mapQuery'],
        'social' => ['whatsappPhone', 'telegramUsername', 'instagramUsername'],
    ];

    /**
     * @var list<string>
     */
    private const array UPPERCASED = ['storefront_price_currency', 'storefront_country'];

    /**
     * The contact email is a placeholder on the store's own domain, since the storefront publishes it.
     *
     * @return array<string, string>
     */
    public static function sampleForm(string $storeName, string $contactEmail): array
    {
        return [
            'storefront_name_en' => $storeName,
            'storefront_name_fa' => $storeName,
            'storefront_business_type' => 'Florist',
            'storefront_price_currency' => CurrencyIntegration::defaultCode(),
            'storefront_locality' => 'Tehran',
            'storefront_country' => 'IR',
            'storefront_mobile_phone' => '00000000000',
            'storefront_office_phone' => '00000000000',
            'storefront_contact_email' => $contactEmail,
            'storefront_hours_open' => '08:00',
            'storefront_hours_close' => '21:00',
            'storefront_map_query' => '35.7,51.4',
            'storefront_whatsapp_phone' => '00000000000',
            'storefront_telegram_username' => 'sample_store',
            'storefront_instagram_username' => 'sample_store',
        ];
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function toConfiguration(array $form): array
    {
        $configuration = ['journalEnabled' => ($form['storefront_journal_enabled'] ?? false) === true, ...self::commerceIntent($form, includeDefaults: true)];

        foreach (self::FIELDS as $field => $path) {
            Arr::set($configuration, $path, self::value($form, $field));
        }

        // Per-locale copy overrides are the only way a store customizes its wording.
        $messages = self::messages($form);

        if ($messages !== []) {
            $configuration['messages'] = $messages;
        }

        return array_filter($configuration, is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @return array<string, mixed>
     */
    public static function toEditableForm(array $configuration): array
    {
        $form = [];

        foreach (self::EDITABLE_FIELDS as $field) {
            $form[$field] = Arr::get($configuration, self::FIELDS[$field]);
        }

        return $form;
    }

    /**
     * @param  array<string, mixed>  $configuration
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function updateEditable(array $configuration, array $form): array
    {
        $names = Arr::get($form, 'storefront_name');
        $names = is_array($names) ? array_filter(
            $names,
            fn (mixed $name, mixed $locale): bool => is_string($locale) && is_string($name) && mb_trim($name) !== '',
            ARRAY_FILTER_USE_BOTH,
        ) : [];

        // Retain translations for languages that are not being edited.
        if ($names !== []) {
            $configuration['name'] = [...Arr::array($configuration, 'name', []), ...$names];
        }

        if (filled(Arr::get($form, 'storefront_price_currency', null))) {
            $configuration['priceCurrency'] = self::value($form, 'storefront_price_currency');
        }

        foreach (self::EDITABLE_FIELDS as $field) {
            if (! array_key_exists($field, $form)) {
                continue;
            }

            $path = self::FIELDS[$field];
            $separator = strpos($path, '.');

            if ($separator === false) {
                $configuration[$path] = self::value($form, $field);

                continue;
            }

            $section = substr($path, 0, $separator);
            $key = substr($path, $separator + 1);
            $nested = $configuration[$section] ?? [];
            $nested = is_array($nested) ? $nested : [];
            $nested[$key] = self::value($form, $field);
            $configuration[$section] = $nested;
        }

        return $configuration;
    }

    /**
     * @param  array<string, mixed>  $form
     */
    private static function value(array $form, string $field): string
    {
        $value = $form[$field] ?? null;
        $value = is_scalar($value) ? (string) $value : '';

        return in_array($field, self::UPPERCASED, true) ? mb_strtoupper($value) : $value;
    }

    /**
     * Malformed entries are dropped, since the storefront refuses to boot on a
     * configuration that does not parse.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, array<string, mixed>>
     */
    private static function messages(array $form): array
    {
        $value = Arr::get($form, 'storefront_messages', null);

        if (! is_array($value)) {
            return [];
        }

        $messages = [];

        foreach ($value as $locale => $overrides) {
            if (! is_string($locale) || $locale === '' || ! is_array($overrides)) {
                continue;
            }

            $overrides = array_filter($overrides, is_string(...), ARRAY_FILTER_USE_KEY);

            if ($overrides !== []) {
                $messages[$locale] = $overrides;
            }
        }

        return $messages;
    }
}
