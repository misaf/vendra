<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Support\StorefrontConfigurationMap;
use Misaf\VendraStore\Support\StorefrontLocalePolicy;
use Misaf\VendraStore\Support\StorefrontRuntimeConfiguration;

final readonly class UpdateStorefrontConfigurationAction
{
    public function __construct(private StorefrontRuntimeConfiguration $runtime) {}

    /** @param array<string, mixed> $form */
    public function execute(StorefrontDeployment $deployment, array $form): void
    {
        DB::transaction(function () use ($deployment, $form): void {
            $deployment = StorefrontDeployment::query()->lockForUpdate()->findOrFail($deployment->id);
            $configuration = StorefrontConfigurationMap::updateEditable($deployment->configuration, $form);

            if (array_key_exists('storefront_default_locale', $form) && blank($form['storefront_default_locale']) && array_key_exists('localization', $configuration)) {
                throw ValidationException::withMessages(['data.storefront_default_locale' => __('vendra-store::attributes.storefront_locale_invalid')]);
            }

            if (filled($form['storefront_default_locale'] ?? null)) {
                $policy = StorefrontLocalePolicy::fromForm($form, $deployment->store);
                foreach ($policy['enabledLocales'] as $locale) {
                    if (blank(Arr::get($configuration, 'name.'.$locale))) {
                        throw ValidationException::withMessages(['data.name' => __('validation.required', ['attribute' => $locale])]);
                    }
                }
                $configuration['localization'] = $policy;
            }

            if ($configuration === $deployment->configuration) {
                return;
            }

            $deployment->update(['configuration' => $configuration]);

            if ($deployment->desired_state->expectsRunning() && $deployment->storeMayServe() && $this->runtime->isConfigured()) {
                dispatch(new ProvisionStorefrontJob($deployment->id, force: true))->afterCommit();
            }
        });
    }
}
