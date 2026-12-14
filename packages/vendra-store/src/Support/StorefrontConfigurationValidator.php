<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Support;

use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Validate deployment identity and the saved storefront settings.
 * {@see deploymentRules()} shares the same field lists.
 */
final class StorefrontConfigurationValidator
{
    private const string SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const string DOMAIN = '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i';

    /**
     * The fields derived from the deployment row rather than the form.
     *
     * @var list<string>
     */
    private const array IDENTITY = ['slug', 'domain', 'siteUrl'];

    /**
     * The required fields in the saved storefront configuration.
     *
     * `ogImage` is optional and may be saved as an empty string.
     *
     * @var list<string>
     */
    private const array REQUIRED_STRINGS = ['slug', 'domain', 'siteUrl', 'businessType', 'priceCurrency'];

    /**
     * @return array<string, string>
     */
    public static function deploymentRules(): array
    {
        $rules = [];

        foreach (self::REQUIRED_STRINGS as $key) {
            if (! in_array($key, self::IDENTITY, true)) {
                $rules[$key] = 'required|string';
            }
        }

        $rules['name'] = 'required|array';

        foreach (StorefrontConfigurationMap::PUBLIC_PROFILE_FIELDS as $key => $fields) {
            $rules[$key] = 'sometimes|array';

            foreach ($fields as $field) {
                $rules[$key.'.'.$field] = 'nullable|string';
            }
        }

        return $rules;
    }

    /** @throws InvalidArgumentException */
    public function validate(StorefrontProvisionRequest $request): void
    {
        throw_if(preg_match(self::SLUG, $request->slug) !== 1, InvalidArgumentException::class, 'The storefront slug must contain lowercase letters, digits, and hyphens.');

        throw_if(preg_match(self::DOMAIN, $request->domain) !== 1, InvalidArgumentException::class, 'The storefront domain is invalid.');

        foreach ($request->aliases as $alias) {
            throw_if(preg_match(self::DOMAIN, $alias) !== 1, InvalidArgumentException::class, 'A storefront alias domain is invalid.');
        }

        throw_if(mb_trim($request->image) === '', InvalidArgumentException::class, 'A storefront image is required.');

        $configuration = $request->configuration;

        throw_if((Arr::get($configuration, 'slug', null)) !== $request->slug || (Arr::get($configuration, 'domain', null)) !== $request->domain, InvalidArgumentException::class, 'The storefront configuration identity does not match the deployment.');

        $missing = $this->missingFields($configuration);

        if ($missing !== []) {
            throw new InvalidArgumentException(
                'The storefront configuration is missing required fields: '.implode(', ', $missing).'.',
            );
        }
    }

    /**
     * @param  array<array-key, mixed>  $configuration
     * @return list<string>
     */
    private function missingFields(array $configuration): array
    {
        $missing = [];

        foreach (self::REQUIRED_STRINGS as $key) {
            $value = $configuration[$key] ?? null;

            if (! is_string($value) || mb_trim($value) === '') {
                $missing[] = $key;
            }
        }

        if (! is_array($configuration['name'] ?? null) || $configuration['name'] === []) {
            $missing[] = 'name';
        }

        return $missing;
    }
}
