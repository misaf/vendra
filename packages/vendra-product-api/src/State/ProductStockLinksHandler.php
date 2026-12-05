<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use ApiPlatform\Laravel\Eloquent\State\LinksHandlerInterface;
use ApiPlatform\Metadata\CollectionOperationInterface;
use Illuminate\Database\Eloquent\Builder;
use Misaf\VendraProduct\Models\Product;

/**
 * @implements LinksHandlerInterface<Product>
 */
final class ProductStockLinksHandler implements LinksHandlerInterface
{
    /**
     * @param  Builder<Product>  $builder
     * @return Builder<Product>
     */
    public function handleLinks(Builder $builder, array $uriVariables, array $context): Builder
    {
        $builder->select(['id', 'in_stock', 'quantity'])->inActiveCategory();

        if (! ($context['operation'] ?? null) instanceof CollectionOperationInterface) {
            $builder->whereKey($uriVariables['id']);
        }

        return $builder;
    }
}
