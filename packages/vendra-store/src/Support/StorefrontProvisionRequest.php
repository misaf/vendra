<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Support;

use Illuminate\Support\Arr;
use InvalidArgumentException;
use JsonException;
use Misaf\VendraStore\Contracts\StorefrontCommerceOperations;
use Misaf\VendraStore\Models\StorefrontDeployment;
use SensitiveParameter;

final readonly class StorefrontProvisionRequest
{
    /**
     * @param  array<string, mixed>  $configuration  the saved storefront configuration
     * @param  list<string>  $aliases  the other domains the storefront also answers on
     * @param  list<string>  $commerceOperations
     */
    public function __construct(
        public string $slug,
        public string $domain,
        public string $image,
        public array $configuration,
        public array $aliases = [],
        #[SensitiveParameter] public ?string $bffSecret = null,
        public array $commerceOperations = [],
    ) {}

    /**
     * Build the request for a deployment.
     *
     * Identity fields come from the deployment row, never the stored configuration.
     */
    public static function for(StorefrontDeployment $deployment, #[SensitiveParameter] ?string $bffSecret = null): self
    {
        $storefrontImage = $deployment->storefrontImage;

        throw_if($storefrontImage === null, InvalidArgumentException::class, 'Select a storefront image before deploying this storefront.');

        $apiUrl = resolve(StorefrontSettings::class)->resolvedApiUrl();

        return new self(
            slug: $deployment->slug,
            domain: $deployment->domain,
            image: $storefrontImage->image,
            configuration: [
                ...$deployment->configuration,
                'slug' => $deployment->slug,
                'domain' => $deployment->domain,
                'siteUrl' => 'https://'.$deployment->domain,
            ],
            aliases: $deployment->aliasDomains(),
            bffSecret: $bffSecret,
            commerceOperations: app()->bound(StorefrontCommerceOperations::class)
                && filter_var($apiUrl, FILTER_VALIDATE_URL) !== false
                && parse_url($apiUrl, PHP_URL_SCHEME) === 'https'
                ? resolve(StorefrontCommerceOperations::class)->available()
                : [],
        );
    }

    /** @return array{defaultLocale: string, enabledLocales: list<string>, multilingual: bool}|null */
    public function localization(): ?array
    {
        return array_key_exists('localization', $this->configuration)
            ? StorefrontLocalePolicy::validate($this->configuration['localization'])
            : null;
    }

    public function journalEnabled(): bool
    {
        return ($this->configuration['journalEnabled'] ?? false) === true;
    }

    /** @return array<string, string> */
    public function commerceEnvironment(): array
    {
        $environment = [];
        foreach ([
            'orderingEnabled' => 'VF_ORDERING_ENABLED',
            'orderHistoryEnabled' => 'VF_ORDER_HISTORY_ENABLED',
            'wishlistEnabled' => 'VF_WISHLIST_ENABLED',
        ] as $key => $variable) {
            $environment[$variable] = filled($this->bffSecret)
                && ($this->configuration[$key] ?? false) === true
                && in_array($key, $this->commerceOperations, true) ? '1' : '0';
        }

        return $environment;
    }

    /**
     * Export only the fields the Design System renders, including explicitly cleared values.
     *
     * @return array{name: array<string, string>, address: array<string, string>, contact: array<string, string>, social: array<string, string>}
     */
    public function publicProfile(): array
    {
        $profile = ['name' => [], 'address' => [], 'contact' => [], 'social' => []];

        $localization = $this->localization();
        foreach (Arr::array($this->configuration, 'name', []) as $locale => $name) {
            if ($localization !== null && ! in_array($locale, $localization['enabledLocales'], true)) {
                continue;
            }
            if (is_string($locale) && preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/iD', $locale) === 1 && is_string($name) && mb_trim($name) !== '') {
                $profile['name'][$locale] = mb_trim($name);
            }
        }

        foreach (StorefrontConfigurationMap::PUBLIC_PROFILE_FIELDS as $section => $fields) {
            foreach ($fields as $field) {
                $value = Arr::get($this->configuration, $section.'.'.$field);
                $profile[$section][$field] = is_string($value) ? mb_trim($value) : '';
            }
        }

        return $profile;
    }

    /**
     * @throws JsonException
     */
    public function configurationFingerprint(): string
    {
        // Also replace containers created before the public profile was sent.
        $credentialFingerprint = $this->bffSecret === null ? '' : hash('sha256', $this->bffSecret).':';

        // Keep existing default-off snapshots compatible while detecting changes in effective availability.
        $enabledCommerce = array_keys(array_filter($this->commerceEnvironment(), fn (string $value): bool => $value === '1'));
        $commerceFingerprint = $enabledCommerce === [] ? '' : implode(',', $enabledCommerce).':';

        return hash('sha256', 'public-profile-v1:'.$credentialFingerprint.$commerceFingerprint.json_encode(
            $this->configuration,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ));
    }
}
