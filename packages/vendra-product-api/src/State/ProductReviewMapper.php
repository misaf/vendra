<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use Illuminate\Database\Eloquent\Model;
use Misaf\VendraApi\State\Concerns\NormalizesResourceValues;
use Misaf\VendraApi\State\ResourceMapper;
use Misaf\VendraProduct\Models\ProductReview;
use Misaf\VendraProductApi\ApiResource\ProductReviewResource;
use UnexpectedValueException;

final class ProductReviewMapper implements ResourceMapper
{
    use NormalizesResourceValues;

    public function map(Model $model): ProductReviewResource
    {
        throw_unless($model instanceof ProductReview, UnexpectedValueException::class, 'Expected a product review model.');

        return new ProductReviewResource(
            id: $model->id,
            productId: $model->product_id,
            rating: $model->rating,
            body: $this->normalizeTranslations($model->body ?? []),
        );
    }
}
