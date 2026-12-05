<?php

declare(strict_types=1);

use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Database\Factories\ProductPriceFactory;

it('publishes the compare-at amount from the start until the end of the sale', function (): void {
    makeCurrentTestTenant();
    $start = now()->startOfSecond();
    $end = $start->copy()->addDay();
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create();
    $price = ProductPriceFactory::new()->forProduct($product)->create([
        'currency_code' => 'USD',
        'price' => 1300,
        'compare_at_minor_amount' => 1850,
        'sale_starts_at' => $start,
        'sale_ends_at' => $end,
    ]);
    $headers = ['Accept' => 'application/ld+json'];
    $url = "/api/catalog/product-prices/{$price->id}";

    $this->travelTo($start->copy()->subSecond());
    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('compareAtMinorAmount', null)
        ->assertJsonPath('saleStartsAt', null)
        ->assertJsonPath('saleEndsAt', null);

    $this->travelTo($start);
    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('minorAmount', 1300)
        ->assertJsonPath('currency', 'USD')
        ->assertJsonPath('compareAtMinorAmount', 1850)
        ->assertJsonPath('saleStartsAt', $start->toAtomString())
        ->assertJsonPath('saleEndsAt', $end->toAtomString());

    foreach (['productPrices', 'latestProductPrice'] as $relationship) {
        $this->getJson("/api/catalog/products/{$product->id}?include={$relationship}", [
            'Accept' => 'application/vnd.api+json',
        ])->assertOk()
            ->assertJsonPath('included.0.attributes.compareAtMinorAmount', 1850);
    }

    $this->travelTo($end);
    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('minorAmount', 1300)
        ->assertJsonPath('compareAtMinorAmount', null)
        ->assertJsonPath('saleStartsAt', null)
        ->assertJsonPath('saleEndsAt', null);
});

it('uses an explicit compare-at amount even without dates and does not infer a promotion from history', function (): void {
    makeCurrentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create();
    $factory = ProductPriceFactory::new()->forProduct($product)->forCurrencyCode('USD');
    $factory->create(['price' => 2000]);
    $latest = $factory->create(['price' => 1400]);
    $url = "/api/catalog/product-prices/{$latest->id}";
    $headers = ['Accept' => 'application/ld+json'];

    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('minorAmount', 1400)
        ->assertJsonPath('compareAtMinorAmount', null);

    $latest->update(['compare_at_minor_amount' => 1700]);

    $this->getJson($url, $headers)
        ->assertOk()
        ->assertJsonPath('compareAtMinorAmount', 1700)
        ->assertJsonPath('saleStartsAt', null)
        ->assertJsonPath('saleEndsAt', null);
});
