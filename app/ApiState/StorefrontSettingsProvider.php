<?php

declare(strict_types=1);

namespace App\ApiState;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\StorefrontSettingsResource;
use App\ApiResource\StorefrontTrustSeal;
use App\Settings\GeneralSettings;
use Illuminate\Support\Arr;

/**
 * @implements ProviderInterface<StorefrontSettingsResource>
 */
final class StorefrontSettingsProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): StorefrontSettingsResource
    {
        return new StorefrontSettingsResource(
            id: 'current',
            trustSeals: array_map(
                static fn (array $seal): StorefrontTrustSeal => new StorefrontTrustSeal(
                    kind: Arr::string($seal, 'kind'),
                    verificationUrl: Arr::string($seal, 'verificationUrl'),
                    imageUrl: Arr::string($seal, 'imageUrl'),
                ),
                resolve(GeneralSettings::class)->trustSeals,
            ),
        );
    }
}
