<?php

declare(strict_types=1);

namespace Misaf\VendraProductApi\State;

use Illuminate\Database\Eloquent\Model;
use Misaf\VendraApi\State\ResourceMapper;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProductApi\ApiResource\ProductStockResource;
use UnexpectedValueException;

final class ProductStockMapper implements ResourceMapper
{
    public function map(Model $model): ProductStockResource
    {
        throw_unless($model instanceof Product, UnexpectedValueException::class, 'Expected a product model.');

        return new ProductStockResource($model->id, $model->in_stock, $model->quantity);
    }
}
