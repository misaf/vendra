<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\ApiState\RedeemCartHandoffProcessor;
use App\Http\Requests\RedeemCartHandoffRequest;

#[ApiResource(
    shortName: 'RedeemedCartHandoff',
    operations: [
        new Post(
            uriTemplate: '/sales/cart-handoffs/redeem',
            read: false,
            deserialize: false,
            rules: RedeemCartHandoffRequest::class,
            middleware: ['auth:sanctum', 'throttle:20,1'],
            processor: RedeemCartHandoffProcessor::class,
        ),
    ],
)]
final readonly class RedeemedCartHandoffResource
{
    /** @param  list<array{productId: int, quantity: int, unitMinorAmount: int}>  $lines */
    public function __construct(
        public string $cartToken,
        public string $currencyCode,
        public array $lines,
    ) {}
}
