<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\ApiState\StorefrontSettingsProvider;

#[ApiResource(
    shortName: 'StorefrontSettings',
    operations: [
        new Get(uriTemplate: '/storefront/settings', read: true, provider: StorefrontSettingsProvider::class),
    ],
)]
final readonly class StorefrontSettingsResource
{
    /**
     * @param  list<StorefrontTrustSeal>  $trustSeals
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public array $trustSeals,
    ) {}
}
