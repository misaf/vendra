<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\ApiResource;

use ApiPlatform\Laravel\Eloquent\Filter\EqualsFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use Misaf\VendraApi\State\EloquentResourceOptions;
use Misaf\VendraApi\State\EloquentResourceProvider;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProductApi\State\ProductStockLinksHandler;
use Misaf\VendraProductApi\State\ProductStockMapper;

#[ApiResource(
    shortName: 'ProductStock',
    provider: EloquentResourceProvider::class,
    stateOptions: new EloquentResourceOptions(
        modelClass: Product::class,
        handleLinks: ProductStockLinksHandler::class,
        mapper: ProductStockMapper::class,
    ),
)]
#[Get(
    uriTemplate: '/catalog/product-stock/{id}',
    openapi: new OpenApiOperation(tags: ['ProductStock']),
)]
#[GetCollection(
    uriTemplate: '/catalog/product-stock',
    paginationEnabled: true,
    order: ['id' => 'ASC'],
    openapi: new OpenApiOperation(tags: ['ProductStock'], summary: 'Refresh stock for public products.'),
    parameters: [
        'categoryId' => new QueryParameter(
            key: 'categoryId',
            property: 'product_category_id',
            filter: EqualsFilter::class,
            constraints: ['integer', 'min:1'],
        ),
    ],
)]
final readonly class ProductStockResource
{
    public function __construct(
        #[ApiProperty(identifier: true, description: 'The catalog product identifier')]
        public int $id,
        public bool $inStock,
        public int $quantity,
    ) {}
}
