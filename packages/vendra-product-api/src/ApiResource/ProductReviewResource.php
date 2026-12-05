<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\ApiResource;

use ApiPlatform\Laravel\Eloquent\Filter\EqualsFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use Misaf\VendraApi\State\EloquentResourceOptions;
use Misaf\VendraApi\State\EloquentResourceProvider;
use Misaf\VendraProduct\Models\ProductReview;
use Misaf\VendraProductApi\State\ProductReviewLinksHandler;
use Misaf\VendraProductApi\State\ProductReviewMapper;

#[ApiResource(
    shortName: 'ProductReview',
    provider: EloquentResourceProvider::class,
    stateOptions: new EloquentResourceOptions(
        modelClass: ProductReview::class,
        handleLinks: ProductReviewLinksHandler::class,
        mapper: ProductReviewMapper::class,
    ),
)]
#[Get(uriTemplate: '/catalog/product-reviews/{id}')]
#[GetCollection(
    uriTemplate: '/catalog/product-reviews',
    order: ['id' => 'DESC'],
    parameters: [
        'productId' => new QueryParameter(
            key: 'productId',
            property: 'product_id',
            filter: EqualsFilter::class,
            constraints: ['integer', 'min:1'],
        ),
    ],
)]
final readonly class ProductReviewResource
{
    /** @param  array<string, string>  $body */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public int $productId,
        public int $rating,
        public array $body,
    ) {}
}
