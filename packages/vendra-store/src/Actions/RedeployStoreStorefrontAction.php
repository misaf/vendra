<?php

declare(strict_types=1);

namespace Misaf\VendraStore\Actions;

use Illuminate\Support\Facades\DB;
use Misaf\VendraStore\Enums\StorefrontDesiredState;
use Misaf\VendraStore\Jobs\ProvisionStorefrontJob;
use Misaf\VendraStore\Models\StorefrontDeployment;

final class RedeployStoreStorefrontAction
{
    public function execute(StorefrontDeployment $deployment, ?bool $journalEnabled = null): void
    {
        DB::transaction(function () use ($deployment, $journalEnabled): void {
            $deployment = StorefrontDeployment::query()->lockForUpdate()->findOrFail($deployment->id);
            $deployment->assertStoreMayServe();

            if ($journalEnabled !== null) {
                $deployment->update(['configuration' => [
                    ...$deployment->configuration,
                    'journalEnabled' => $journalEnabled,
                ]]);
            }

            $deployment->markDesiredState(StorefrontDesiredState::Running);

            dispatch(new ProvisionStorefrontJob($deployment->id, force: true))->afterCommit();
        });
    }
}
