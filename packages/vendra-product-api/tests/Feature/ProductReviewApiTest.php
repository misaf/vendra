<?php

declare(strict_types=1);

use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;

it('lists and summarizes only published reviews for visible catalog products', function (): void {
    makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create();
    $headers = ['Accept' => 'application/ld+json'];
    $reviewsPath = '/api/catalog/product-reviews';
    $productPath = "/api/catalog/products/{$product->id}";
    $draft = $product->reviews()->create(['rating' => 1, 'published' => false]);

    $this->getJson($productPath, $headers)
        ->assertOk()
        ->assertJsonPath('reviewCount', 0)
        ->assertJsonPath('averageRating', null);

    $first = $product->reviews()->create([
        'rating' => 5,
        'body' => ['en' => 'Works well', 'de' => 'Funktioniert gut'],
        'published' => true,
    ]);
    $second = $product->reviews()->create(['rating' => 4, 'published' => true]);
    ProductFactory::new()->forCategory($category)->create()
        ->reviews()->create(['rating' => 2, 'published' => true]);
    $hiddenCategory = ProductCategoryFactory::new()->inactive()->create();
    $hiddenReview = ProductFactory::new()->forCategory($hiddenCategory)->create()
        ->reviews()->create(['rating' => 3, 'published' => true]);

    $this->getJson("{$reviewsPath}?productId={$product->id}", $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 2)
        ->assertJsonPath('member.0.id', $second->id)
        ->assertJsonPath('member.1.body.de', 'Funktioniert gut');
    $this->getJson("{$reviewsPath}/{$draft->id}", $headers)->assertNotFound();
    $this->getJson("{$reviewsPath}/{$hiddenReview->id}", $headers)->assertNotFound();
    $this->getJson($productPath, $headers)->assertOk()
        ->assertJsonPath('reviewCount', 2)->assertJsonPath('averageRating', 4.5);

    $first->update(['published' => false]);

    $this->getJson("{$reviewsPath}/{$first->id}", $headers)->assertNotFound();
    $this->getJson($productPath, $headers)->assertOk()->assertJsonPath('reviewCount', 1);
});

it('isolates published reviews between catalog tenants', function (): void {
    $tenant = makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create();
    $review = $product->reviews()->create(['rating' => 5, 'published' => true]);
    $headers = ['Accept' => 'application/ld+json'];

    makeCurrentTestTenant();

    $this->getJson("/api/catalog/product-reviews/{$review->id}", $headers)->assertNotFound();
    $this->getJson("/api/catalog/product-reviews?productId={$product->id}", $headers)
        ->assertOk()->assertJsonPath('totalItems', 0);

    switchToTestTenant($tenant);

    $this->getJson("/api/catalog/product-reviews/{$review->id}", $headers)
        ->assertOk()->assertJsonPath('rating', 5);
});
