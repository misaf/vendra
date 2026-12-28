<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Actions;

use Illuminate\Support\Facades\DB;
use Misaf\VendraStore\Enums\StorefrontDesiredState;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\StorefrontDeployment;
use Misaf\VendraStore\Support\StorefrontConfigurationMap;

final class RedeployStoreStorefrontAction
{
    /** @param array<string, mixed> $commerceForm */
    public function execute(StorefrontDeployment $deployment, ?bool $journalEnabled = null, array $commerceForm = []): void
    {
        DB::transaction(function () use ($deployment, $journalEnabled, $commerceForm): void {
            $deployment = StorefrontDeployment::query()->lockForUpdate()->findOrFail($deployment->id);
            $deployment->assertStoreMayServe();

            if ($journalEnabled !== null || $commerceForm !== []) {
                $deployment->update(['configuration' => [
                    ...$deployment->configuration,
                    ...($journalEnabled === null ? [] : ['journalEnabled' => $journalEnabled]),
                    ...StorefrontConfigurationMap::commerceIntent($commerceForm),
                ]]);
            }

            $deployment->markDesiredState(StorefrontDesiredState::Running);

            ProvisionStorefrontJob::dispatchAfterCommit($deployment->id, force: true);
        });
    }
}
