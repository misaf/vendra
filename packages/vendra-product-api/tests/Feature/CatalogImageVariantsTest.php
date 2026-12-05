<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductCategory;

beforeEach(function (): void {
    makeCurrentTestTenant();
    config()->set('media-library.queue_conversions_by_default', false);
    Storage::fake('public');
    Storage::fake('local');
});

it('publishes measured square candidates and localized category alternative text for public media', function (): void {
    $category = ProductCategoryFactory::new()->active()->create([
        'name' => ['en' => 'Roses', 'fa' => 'رزها'],
    ]);
    $media = $category->addMedia(UploadedFile::fake()->image('roses.jpg', 1200, 900))
        ->withCustomProperties(['alt' => ['fa' => 'دسته گل رز']])
        ->toMediaCollection(ProductCategory::MEDIA_COLLECTION, 'public');
    $private = $category->addMedia(UploadedFile::fake()->image('private.jpg', 100, 100))
        ->toMediaCollection(ProductCategory::MEDIA_COLLECTION, 'local');

    $this->getJson("/api/catalog/product-categories/{$category->id}?include=multimedia", [
        'Accept' => 'application/vnd.api+json',
    ])->assertOk()
        ->assertJsonCount(1, 'included')
        ->assertJsonPath('included.0.attributes.id', $media->id)
        ->assertJsonPath('included.0.attributes.alt', ['en' => 'Roses', 'fa' => 'دسته گل رز'])
        ->assertJsonCount(3, 'included.0.attributes.imageCandidates')
        ->assertJsonPath('included.0.attributes.imageCandidates.0.kind', 'category-square')
        ->assertJsonPath('included.0.attributes.imageCandidates.0.width', 800)
        ->assertJsonPath('included.0.attributes.imageCandidates.0.height', 800)
        ->assertJsonPath('included.0.attributes.imageCandidates.1.width', 400)
        ->assertJsonPath('included.0.attributes.imageCandidates.1.height', 400);

    $headers = ['Accept' => 'application/ld+json'];
    $this->getJson("/api/content/multimedia/{$media->id}", $headers)
        ->assertOk()
        ->assertJsonCount(3, 'imageCandidates')
        ->assertJsonPath('imageCandidates.2.width', 200)
        ->assertJsonPath('imageCandidates.2.height', 200);

    $this->getJson("/api/content/multimedia/{$private->id}", $headers)->assertNotFound();
});

it('publishes a 2400 pixel product candidate only when the source is wide enough', function (): void {
    $product = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())->create();
    $large = $product->addMedia(UploadedFile::fake()->image('display.jpg', 2600, 1300))
        ->toMediaCollection(Product::MEDIA_COLLECTION, 'public');
    $small = $product->addMedia(UploadedFile::fake()->image('fallback.jpg', 1400, 700))
        ->toMediaCollection(Product::MEDIA_COLLECTION, 'public');
    $headers = ['Accept' => 'application/ld+json'];

    $largeResponse = $this->getJson("/api/content/multimedia/{$large->id}", $headers)
        ->assertOk()
        ->assertJsonPath('imageCandidates.0.kind', 'counter-display')
        ->assertJsonPath('imageCandidates.0.width', 2400)
        ->assertJsonPath('imageCandidates.0.height', 1200);
    expect($largeResponse->json('imageCandidates.0.url'))->toEndWith('.webp');

    $this->getJson("/api/content/multimedia/{$small->id}", $headers)
        ->assertOk()
        ->assertJsonPath('imageCandidates', [])
        ->assertJsonPath('generatedConversions.extra-large', true);
});
