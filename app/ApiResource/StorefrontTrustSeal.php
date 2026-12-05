<?php

declare(strict_types=1);

namespace App\ApiResource;

final readonly class StorefrontTrustSeal
{
    public function __construct(
        public string $kind,
        public string $verificationUrl,
        public string $imageUrl,
    ) {}
}
