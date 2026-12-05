<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use ApiPlatform\Laravel\Eloquent\State\LinksHandlerInterface;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\GetCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProductApi\State\Concerns\MapsCatalogResources;

/**
 * @implements LinksHandlerInterface<Product>
 */
final class ProductLinksHandler implements LinksHandlerInterface
{
    use MapsCatalogResources;

    /**
     * @param  Builder<Product>  $builder
     * @return Builder<Product>
     */
    public function handleLinks(Builder $builder, array $uriVariables, array $context): Builder
    {
        $builder
            ->with([
                // Rendered as a reference (id + localized name) by the mapper.
                'productCategory:id,name',
                'productPrices:id,product_id,currency_code,price',
                'latestProductPrice:product_prices.id,product_prices.product_id,product_prices.currency_code,product_prices.price',
                'multimedia',
                ...$this->attributeRelations(),
            ])
            ->whereHas('productCategory', fn (Builder $query): Builder => $query->active());

        $operation = Arr::get($context, 'operation');

        if ($operation instanceof GetCollection && Arr::get($operation->getExtraProperties() ?? [], 'storefront_featured') === true) {
            $builder->whereNotNull('featured_rank');
        }

        if (! $operation instanceof CollectionOperationInterface) {
            $mcpData = Arr::get($context, 'mcp_data', []);
            $builder->whereKey(Arr::get($uriVariables, 'id', is_array($mcpData) ? (Arr::get($mcpData, 'id', null)) : null));
        }

        return $builder;
    }
}
