<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use ApiPlatform\Laravel\Eloquent\State\LinksHandlerInterface;
use ApiPlatform\Metadata\CollectionOperationInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductPrice;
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
        $priceTable = (new ProductPrice)->getTable();
        $priceColumns = [
            'id', 'product_id', 'currency_code', 'price', 'compare_at_minor_amount', 'sale_starts_at', 'sale_ends_at',
        ];
        $selectedPriceColumns = implode(',', array_map(
            static fn (string $column): string => $priceTable.'.'.$column,
            $priceColumns,
        ));

        $builder
            ->withCount('publishedReviews')
            ->withAvg('publishedReviews', 'rating')
            ->with([
                // Rendered as a reference (id + localized name) by the mapper.
                'productCategory:id,name',
                'productPrices:'.$selectedPriceColumns,
                'latestProductPrice:'.$selectedPriceColumns,
                'multimedia',
                ...$this->attributeRelations(),
            ])
            ->inActiveCategory();

        if (! (Arr::get($context, 'operation', null)) instanceof CollectionOperationInterface) {
            $mcpData = Arr::get($context, 'mcp_data', []);
            $builder->whereKey(Arr::get($uriVariables, 'id', is_array($mcpData) ? (Arr::get($mcpData, 'id', null)) : null));
        }

        return $builder;
    }
}
