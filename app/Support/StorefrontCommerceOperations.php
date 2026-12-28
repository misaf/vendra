<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Misaf\VendraStore\Contracts\StorefrontCommerceOperations as StorefrontCommerceOperationsContract;

final class StorefrontCommerceOperations implements StorefrontCommerceOperationsContract
{
    public function available(): array
    {
        if (! Route::has([
            'storefront.customer-session.issue',
            'storefront.customer-session.restore',
            'storefront.customer-session.revoke',
            'storefront.customer-session.show',
            'storefront.customer-session.destroy',
        ])) {
            return [];
        }

        $operations = [
            'orderingEnabled' => [
                'storefront.ordering.show',
                'storefront.ordering.update',
                'storefront.ordering.review',
                'storefront.ordering.place',
            ],
            'orderHistoryEnabled' => [
                '_api_/api/sales/orders_get_collection',
                '_api_/api/sales/orders/{id}_get',
            ],
            'wishlistEnabled' => [
                '_api_/api/customers/wishlists_get_collection',
                '_api_/api/customers/saved-items_post',
                '_api_/api/customers/saved-items/{id}_delete',
            ],
        ];

        return array_keys(array_filter($operations, Route::has(...)));
    }
}
