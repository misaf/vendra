<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use ApiPlatform\Laravel\ApiResource\ValidationError;
use ApiPlatform\Laravel\Eloquent\State\LinksHandlerInterface;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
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

        $operation = Arr::get($context, 'operation');

        $this->applyEffectivePrice($builder, $operation instanceof Operation ? $operation : null);

        if ($operation instanceof GetCollection && Arr::get($operation->getExtraProperties() ?? [], 'storefront_featured') === true) {
            $builder->whereNotNull('featured_rank');
        }

        if (! $operation instanceof CollectionOperationInterface) {
            $mcpData = Arr::get($context, 'mcp_data', []);
            $builder->whereKey(Arr::get($uriVariables, 'id', is_array($mcpData) ? (Arr::get($mcpData, 'id', null)) : null));
        }

        return $builder;
    }

    /**
     * @param  Builder<Product>  $builder
     */
    private function applyEffectivePrice(Builder $builder, ?Operation $operation): void
    {
        $parameters = $operation?->getParameters();
        $currency = $parameters?->get('currency')?->getValue();
        $currency = is_string($currency) ? strtoupper($currency) : ProductPrice::defaultCurrencyCode();

        if (! ProductPrice::supportsCurrencyCode($currency)) {
            throw new ValidationError('The currency must be a supported currency code.', 'currency', violations: [['propertyPath' => 'currency', 'message' => 'The currency must be a supported currency code.']]);
        }

        $minimum = $parameters?->get('minPriceMinor')?->getValue();
        $maximum = $parameters?->get('maxPriceMinor')?->getValue();
        $minimum = is_numeric($minimum) ? (int) $minimum : null;
        $maximum = is_numeric($maximum) ? (int) $maximum : null;

        if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
            throw new ValidationError('The maximum price must be greater than or equal to the minimum price.', 'maxPriceMinor', violations: [['propertyPath' => 'maxPriceMinor', 'message' => 'The maximum price must be greater than or equal to the minimum price.']]);
        }

        $effectivePrice = ProductPrice::query()
            ->whereColumn('product_id', $builder->getModel()->qualifyColumn('id'))
            ->latestInCurrency($currency)
            ->limit(1);

        $effectiveId = (clone $effectivePrice)->select('id');
        $builder->addSelect(['effective_product_price_id' => $effectiveId]);

        if ($minimum !== null || $maximum !== null) {
            $priceInRange = ProductPrice::query()->where('id', '=', $effectiveId);

            if ($minimum !== null) {
                $priceInRange->where('price', '>=', $minimum);
            }

            if ($maximum !== null) {
                $priceInRange->where('price', '<=', $maximum);
            }

            $builder->whereExists($priceInRange->toBase());
        }

        $direction = $parameters?->get('sort[price]')?->getValue();

        if (in_array($direction, ['asc', 'desc'], true)) {
            $builder
                ->orderByRaw('CASE WHEN effective_product_price_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy($effectivePrice->select('price'), $direction)
                ->orderBy($builder->getModel()->qualifyColumn('id'));
        }
    }
}
