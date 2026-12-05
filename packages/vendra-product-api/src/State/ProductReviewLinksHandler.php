<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use ApiPlatform\Laravel\Eloquent\State\LinksHandlerInterface;
use ApiPlatform\Metadata\CollectionOperationInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Misaf\VendraProduct\Models\ProductReview;

/** @implements LinksHandlerInterface<ProductReview> */
final class ProductReviewLinksHandler implements LinksHandlerInterface
{
    /**
     * @param  Builder<ProductReview>  $builder
     * @return Builder<ProductReview>
     */
    public function handleLinks(Builder $builder, array $uriVariables, array $context): Builder
    {
        $builder->published()->whereHas('product.productCategory', fn (Builder $query): Builder => $query->active());

        if (! Arr::get($context, 'operation') instanceof CollectionOperationInterface) {
            $builder->whereKey(Arr::get($uriVariables, 'id'));
        }

        return $builder;
    }
}
