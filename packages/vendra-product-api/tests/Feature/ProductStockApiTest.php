<?php

declare(strict_types=1);

use Misaf\VendraProduct\Actions\DeductProductStockAction;
use Misaf\VendraProduct\Actions\RestockProductsAction;
use Misaf\VendraProduct\Actions\SetProductStockAction;
use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;

it('documents stock refresh endpoints under the ProductStock tag', function (): void {
    makeCurrentTestTenant();

    $paths = $this->getJson('/api/docs.jsonopenapi?tags=ProductStock', ['Accept' => 'application/vnd.openapi+json'])
        ->assertOk()
        ->json('paths');

    expect(array_keys($paths))->toEqualCanonicalizing([
        '/api/catalog/product-stock',
        '/api/catalog/product-stock/{id}',
    ]);
});

it('refreshes only the stock fields as a public product is depleted and restocked', function (): void {
    makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create(['quantity' => 2, 'in_stock' => true]);
    $headers = ['Accept' => 'application/vnd.api+json'];

    $before = $this->getJson('/api/catalog/product-stock', $headers)
        ->assertOk()
        ->assertJsonPath('data.0.attributes', ['id' => $product->id, 'inStock' => true, 'quantity' => 2]);

    $this->getJson('/api/catalog/product-stock', $headers)->assertExactJson($before->json());

    resolve(DeductProductStockAction::class)->execute([$product->id => 2]);

    $this->getJson('/api/catalog/product-stock', $headers)
        ->assertOk()
        ->assertJsonPath('data.0.attributes', ['id' => $product->id, 'inStock' => false, 'quantity' => 0]);

    resolve(RestockProductsAction::class)->execute([$product->id => 3]);
    resolve(SetProductStockAction::class)->execute($product->refresh(), true);

    $this->getJson("/api/catalog/product-stock/{$product->id}", $headers)
        ->assertOk()
        ->assertJsonPath('data.attributes', ['id' => $product->id, 'inStock' => true, 'quantity' => 3]);
});

it('scopes stock results to the current tenant and active catalog categories', function (): void {
    makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $visible = ProductFactory::new()->forCategory($category)->create();
    $hidden = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->inactive()->create())->create();
    $deleted = ProductFactory::new()->forCategory($category)->create();
    $deleted->delete();

    $tenant = currentTestTenant();
    $otherTenant = makeCurrentTestTenant();
    $other = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())->create();
    switchToTestTenant($tenant);

    $headers = ['Accept' => 'application/ld+json'];
    $this->getJson('/api/catalog/product-stock', $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $visible->id);

    foreach ([$hidden, $deleted, $other] as $privateProduct) {
        $this->getJson("/api/catalog/product-stock/{$privateProduct->id}", $headers)->assertNotFound();
    }

    switchToTestTenant($otherTenant);

    $this->getJson('/api/catalog/product-stock', $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $other->id);
});

it('filters stock by category and paginates it in product ID order', function (): void {
    makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $first = ProductFactory::new()->forCategory($category)->create();
    $second = ProductFactory::new()->forCategory($category)->create();
    $third = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())->create();
    $headers = ['Accept' => 'application/ld+json'];
    $url = "/api/catalog/product-stock?categoryId={$category->id}&itemsPerPage=1";

    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 2)
        ->assertJsonCount(1, 'member')
        ->assertJsonPath('member.0.id', $first->id);

    $this->getJson($url.'&page=2', $headers)
        ->assertOk()
        ->assertJsonPath('member.0.id', $second->id);

    $this->getJson("/api/catalog/product-stock?categoryId={$third->product_category_id}", $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $third->id);
});
