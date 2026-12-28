<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Filament\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Misaf\VendraStore\Models\Store;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Models\StorefrontImage;
use Misaf\VendraStore\Support\StorefrontConfigurationMap;
use Misaf\VendraStore\Support\StorefrontLocalePolicy;
use Misaf\VendraSupport\Capabilities\CurrencyIntegration;
use Misaf\VendraSupport\Filament\Forms\Components\BooleanToggle;

final class StorefrontConfigurationFields
{
    /** @return list<Select|TextInput> */
    public static function creationIdentityFields(bool $optional): array
    {
        return array_values(array_filter(
            self::identityFields($optional),
            fn (Select|TextInput|Hidden $field): bool => ($field instanceof Select || $field instanceof TextInput)
                && in_array($field->getName(), ['storefront_image_id', 'storefront_slug'], true),
        ));
    }

    /** @return list<Select|BooleanToggle> */
    public static function localeFields(?Store $store = null): array
    {
        $options = array_intersect_key(['en' => 'English', 'fa' => 'فارسی', 'ar' => 'العربية'], array_flip(StorefrontLocalePolicy::available($store)));

        return [
            Select::make('storefront_default_locale')
                ->label(__('vendra-store::attributes.storefront_default_locale'))
                ->helperText(! $store instanceof Store ? null : fn (): string => __('vendra-store::attributes.storefront_locale_legacy_hint'))
                ->options($options)
                ->default(! $store instanceof Store ? array_key_first($options) : null)
                ->required(! $store instanceof Store)
                ->live(),
            BooleanToggle::make('storefront_multilingual')
                ->label(__('vendra-store::attributes.storefront_multilingual'))
                ->default(false)
                ->visible(fn (Get $get): bool => filled($get('storefront_default_locale')))
                ->live(),
            Select::make('storefront_enabled_locales')
                ->label(__('vendra-store::attributes.storefront_enabled_locales'))
                ->options($options)
                ->multiple()
                ->visible(fn (Get $get): bool => filled($get('storefront_default_locale')) && $get('storefront_multilingual') === true)
                ->required(),
        ];
    }

    /** @return list<TextInput> */
    public static function creationLocaleNames(): array
    {
        return array_map(
            fn (string $locale): TextInput => TextInput::make('storefront_name_'.$locale)
                ->label(__('form.name').' ('.$locale.')')
                ->visible(fn (Get $get): bool => $get('storefront_multilingual') === true
                    ? in_array($locale, Arr::wrap($get('storefront_enabled_locales')), true)
                    : $get('storefront_default_locale') === $locale)
                ->required(fn (Get $get): bool => $get('storefront_multilingual') === true)
                ->maxLength(255),
            StorefrontLocalePolicy::available(null),
        );
    }

    /**
     * The fields a store may change after deployment, one tab per group.
     *
     * @return list<Tab>
     */
    public static function editableTabs(): array
    {
        return [
            Tab::make(__('vendra-store::attributes.storefront_configuration'))
                ->schema([
                    Text::make(__('vendra-store::attributes.storefront_sample_description'))->columnSpanFull(),
                    ...self::onlyEditable(self::identityFields(optional: false)),
                ])
                ->columns(2),
            Tab::make(__('vendra-store::attributes.storefront_contact'))
                ->schema(self::onlyEditable(self::contactFields(optional: false)))
                ->columns(2),
            Tab::make(__('vendra-store::attributes.storefront_location_and_social'))
                ->schema(self::onlyEditable(self::locationAndSocialFields(optional: false)))
                ->columns(2),
        ];
    }

    /**
     * @return list<Section>
     */
    public static function make(bool $optional): array
    {
        return [
            Section::make(__('vendra-store::attributes.storefront_configuration'))
                ->description(__('vendra-store::attributes.storefront_configuration_description'))
                ->schema([
                    ...($optional ? [
                        self::creationToggle(),
                    ] : []),
                    Grid::make(2)
                        ->schema([
                            ...self::identityFields($optional),
                            ...self::contactFields($optional),
                            ...self::locationAndSocialFields($optional),
                        ])
                        ->visible(fn (Get $get): bool => ! $optional || $get('create_storefront') === true)
                        ->columnSpanFull(),
                ])
                ->visibleOn('create')
                ->columnSpanFull(),
        ];
    }

    public static function journalToggle(): BooleanToggle
    {
        return BooleanToggle::make('storefront_journal_enabled')
            ->label(__('vendra-store::attributes.storefront_journal_enabled'))
            ->default(false);
    }

    /** @return list<BooleanToggle> */
    public static function commerceToggles(): array
    {
        return array_map(fn (string $field): BooleanToggle => BooleanToggle::make($field)
            ->label(__('vendra-store::attributes.'.$field))
            ->helperText(__('vendra-store::attributes.storefront_commerce_hint'))
            ->default(false), array_keys(StorefrontConfigurationMap::COMMERCE_FIELDS));
    }

    public static function creationToggle(bool $default = false): BooleanToggle
    {
        return BooleanToggle::make('create_storefront')
            ->label(__('vendra-store::attributes.create_storefront'))
            ->helperText(__('vendra-store::attributes.create_storefront_hint'))
            ->default($default)
            ->live()
            ->columnSpanFull();
    }

    /**
     * @return list<TextInput|Hidden|Select>
     */
    public static function identityFields(bool $optional): array
    {
        $required = fn (Get $get): bool => ! $optional || $get('create_storefront') === true;

        return [
            Select::make('storefront_image_id')
                ->label(__('vendra-store::navigation.storefront_image'))
                ->helperText(__('vendra-store::attributes.storefront_image_hint'))
                ->options(fn (): array => StorefrontImage::query()->active()->orderBy('image')->pluck('image', 'id')->all())
                ->required($required)
                ->searchable()
                ->preload()
                ->native(false)
                ->live(),
            TextInput::make('storefront_slug')
                ->label(__('vendra-store::attributes.storefront_slug'))
                ->helperText(__('vendra-store::attributes.storefront_slug_hint'))
                ->required($required)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(StorefrontDeployment::class, 'slug')
                ->extraAttributes(['dir' => 'ltr'])
                ->placeholder('rose-garden')
                ->maxLength(100),
            TextInput::make('storefront_name_en')
                ->label(__('vendra-store::attributes.storefront_name_en'))
                ->required($required)
                ->maxLength(255),
            TextInput::make('storefront_name_fa')
                ->label(__('vendra-store::attributes.storefront_name_fa'))
                ->required($required)
                ->maxLength(255),
            Hidden::make('storefront_business_type')
                ->default('Florist')
                ->required($required)
                ->dehydrated(),
            Hidden::make('storefront_price_currency')
                ->default(fn (): string => CurrencyIntegration::defaultCode())
                ->required($required)
                ->dehydrated(),
            TextInput::make('storefront_og_image')
                ->label(__('vendra-store::attributes.storefront_og_image'))
                ->helperText(__('vendra-store::attributes.storefront_og_image_hint'))
                ->maxLength(2048),
        ];
    }

    /**
     * @return list<TextInput>
     */
    public static function contactFields(bool $optional): array
    {
        $required = fn (Get $get): bool => ! $optional || $get('create_storefront') === true;

        return [
            TextInput::make('storefront_mobile_phone')
                ->label(__('vendra-store::attributes.storefront_mobile_phone'))
                ->required($required)
                ->tel()
                ->extraAttributes(['dir' => 'ltr'])
                ->placeholder('09121234567')
                ->maxLength(50),
            TextInput::make('storefront_office_phone')
                ->label(__('vendra-store::attributes.storefront_office_phone'))
                ->required($required)
                ->tel()
                ->extraAttributes(['dir' => 'ltr'])
                ->placeholder('02112345678')
                ->maxLength(50),
            TextInput::make('storefront_contact_email')
                ->label(__('vendra-store::attributes.storefront_contact_email'))
                ->required($required)
                ->email()
                ->autocomplete('email')
                ->extraAttributes(['dir' => 'ltr'])
                ->placeholder('contact@example.com')
                ->maxLength(255),
            TextInput::make('storefront_hours_open')
                ->label(__('vendra-store::attributes.storefront_hours_open'))
                ->placeholder('08:00')
                ->extraAttributes(['dir' => 'ltr'])
                ->required($required)
                ->regex('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/'),
            TextInput::make('storefront_hours_close')
                ->label(__('vendra-store::attributes.storefront_hours_close'))
                ->placeholder('21:00')
                ->extraAttributes(['dir' => 'ltr'])
                ->required($required)
                ->regex('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/'),
        ];
    }

    /**
     * @return list<TextInput>
     */
    public static function locationAndSocialFields(bool $optional): array
    {
        $required = fn (Get $get): bool => ! $optional || $get('create_storefront') === true;

        return [
            TextInput::make('storefront_locality')
                ->label(__('vendra-store::attributes.storefront_locality'))
                ->required($required)
                ->maxLength(255),
            TextInput::make('storefront_country')
                ->label(__('vendra-store::attributes.storefront_country'))
                ->default('IR')
                ->extraAttributes(['dir' => 'ltr'])
                ->required($required)
                ->length(2),
            TextInput::make('storefront_map_query')
                ->label(__('vendra-store::attributes.storefront_map_query'))
                ->required($required)
                ->placeholder('35.6892, 51.3890')
                ->maxLength(500),
            TextInput::make('storefront_whatsapp_phone')
                ->label(__('vendra-store::attributes.storefront_whatsapp_phone'))
                ->required($required)
                ->tel()
                ->extraAttributes(['dir' => 'ltr'])
                ->placeholder('+989121234567')
                ->maxLength(50),
            TextInput::make('storefront_telegram_username')
                ->label(__('vendra-store::attributes.storefront_telegram_username'))
                ->required($required)
                ->prefix('@')
                ->extraAttributes(['dir' => 'ltr'])
                ->maxLength(100),
            TextInput::make('storefront_instagram_username')
                ->label(__('vendra-store::attributes.storefront_instagram_username'))
                ->required($required)
                ->prefix('@')
                ->extraAttributes(['dir' => 'ltr'])
                ->maxLength(100),
        ];
    }

    /**
     * @param  list<Select|TextInput|Hidden>  $fields
     * @return list<Select|TextInput|Hidden>
     */
    private static function onlyEditable(array $fields): array
    {
        return array_values(array_map(
            fn (Select|TextInput|Hidden $field): Select|TextInput|Hidden => $field->required(false),
            array_filter($fields, fn (Select|TextInput|Hidden $field): bool => in_array($field->getName(), StorefrontConfigurationMap::EDITABLE_FIELDS, true)),
        ));
    }
}
