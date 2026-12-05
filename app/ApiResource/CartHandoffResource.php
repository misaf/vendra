<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\ApiState\IssueCartHandoffProcessor;
use App\Http\Requests\IssueCartHandoffRequest;

#[ApiResource(
    shortName: 'CartHandoff',
    operations: [
        new Post(
            uriTemplate: '/sales/cart-handoffs',
            read: false,
            deserialize: false,
            rules: IssueCartHandoffRequest::class,
            middleware: ['throttle:30,1'],
            processor: IssueCartHandoffProcessor::class,
        ),
    ],
)]
final readonly class CartHandoffResource
{
    public function __construct(
        public string $token,
        public string $expiresAt,
    ) {}
}
