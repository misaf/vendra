<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Misaf\VendraProduct\Database\Factories\ProductCategoryFactory;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Database\Factories\ProductPriceFactory;
use Misaf\VendraProduct\Models\ProductPrice;
use Misaf\VendraSupport\Contracts\CurrencyResolver;

beforeEach(function (): void {
    makeCurrentTestTenant();
});

it('lists the tenant curated products in rank and product ID order', function (): void {
    $currentTenant = currentTestTenant();
    $category = ProductCategoryFactory::new()->active()->create();
    $factory = ProductFactory::new()->forCategory($category);
    $last = $factory->create(['featured_rank' => 20, 'in_stock' => true]);
    $first = $factory->create(['featured_rank' => 10, 'in_stock' => false]);
    $second = $factory->create(['featured_rank' => 10, 'in_stock' => true]);
    $factory->create();
    ProductFactory::new()->forCategory(ProductCategoryFactory::new()->inactive()->create())
        ->create(['featured_rank' => 1]);
    $factory->create(['featured_rank' => 1])->delete();

    $otherTenant = makeCurrentTestTenant();
    $other = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())
        ->create(['featured_rank' => 1]);
    switchToTestTenant($currentTenant);

    $headers = ['Accept' => 'application/ld+json'];
    $this->getJson('/api/catalog/featured-products?itemsPerPage=2', $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 3)
        ->assertJsonCount(2, 'member')
        ->assertJsonPath('member.0.id', $first->id)
        ->assertJsonPath('member.0.inStock', false)
        ->assertJsonPath('member.1.id', $second->id);

    $this->getJson('/api/catalog/featured-products?itemsPerPage=2&page=2', $headers)
        ->assertOk()
        ->assertJsonPath('member.0.id', $last->id);

    switchToTestTenant($otherTenant);

    $this->getJson('/api/catalog/featured-products', $headers)
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $other->id);
});

it('returns an empty featured collection when the tenant has no curated products', function (): void {
    ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())->create();

    $this->getJson('/api/catalog/featured-products', ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('totalItems', 0)
        ->assertJsonPath('member', []);
});

it('filters catalog items and exposes group and price relationships', function (): void {
    $group = ProductCategoryFactory::new()->active()->create();
    $item = ProductFactory::new()->forCategory($group)->create(['in_stock' => true]);
    $price = ProductPriceFactory::new()->forProduct($item)->forCurrencyCode('USD')->create();
    ProductFactory::new()->forCategory($group)->create(['in_stock' => false]);

    $this->getJson("/api/catalog/products?inStock=1&categoryId={$group->id}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.id', $item->id)
        ->assertJsonPath('member.0.productCategory.id', $group->id)
        ->assertJsonPath('member.0.productPrices.0', "/api/catalog/product-prices/{$price->id}");

    $this->getJson("/api/catalog/product-prices?currency=USD&productId={$item->id}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('totalItems', 1)
        ->assertJsonPath('member.0.product.id', $item->id);
});

it('hides prices belonging to products in inactive categories', function (): void {
    $inactiveCategory = ProductCategoryFactory::new()->inactive()->create();
    $hiddenProduct = ProductFactory::new()->forCategory($inactiveCategory)->create();
    $hiddenPrice = ProductPriceFactory::new()->forProduct($hiddenProduct)->forCurrencyCode('USD')->create();

    $this->getJson("/api/catalog/product-prices/{$hiddenPrice->id}", ['Accept' => 'application/ld+json'])
        ->assertNotFound();

    $this->getJson('/api/catalog/product-prices', ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('totalItems', 0)
        ->assertJsonMissing(['id' => $hiddenPrice->id]);
});

it('embeds only public multimedia on catalog products', function (): void {
    $category = ProductCategoryFactory::new()->active()->create();
    $product = ProductFactory::new()->forCategory($category)->create();
    $mediaAttributes = [
        'collection_name' => 'catalog',
        'mime_type' => 'image/jpeg',
        'size' => 2048,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ];
    $publicAsset = $product->multimedia()->create([
        ...$mediaAttributes,
        'uuid' => (string) Str::uuid(),
        'name' => 'Public product image',
        'file_name' => 'public-product.jpg',
        'disk' => 'public',
        'conversions_disk' => 'public',
    ]);
    $privateAsset = $product->multimedia()->create([
        ...$mediaAttributes,
        'uuid' => (string) Str::uuid(),
        'name' => 'Private product image',
        'file_name' => 'private-product.jpg',
        'disk' => 'private',
        'conversions_disk' => 'private',
    ]);

    $this->getJson("/api/catalog/products/{$product->id}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('multimedia.0', "/api/content/multimedia/{$publicAsset->id}")
        ->assertJsonCount(1, 'multimedia')
        ->assertJsonMissing(["/api/content/multimedia/{$privateAsset->id}"]);
});

it('serves catalog items in the JSON:API envelope with relationships and includes', function (): void {
    $group = ProductCategoryFactory::new()->active()->create();
    $item = ProductFactory::new()->forCategory($group)->create(['in_stock' => true]);
    $price = ProductPriceFactory::new()->forProduct($item)->forCurrencyCode('USD')->create();

    $this->getJson("/api/catalog/products?inStock=1&categoryId={$group->id}&include=productPrices", ['Accept' => 'application/vnd.api+json'])
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.api+json')
        ->assertJsonPath('meta.totalItems', 1)
        ->assertJsonPath('data.0.type', 'Product')
        ->assertJsonPath('data.0.id', "/api/catalog/products/{$item->id}")
        ->assertJsonPath('data.0.attributes.id', $item->id)
        ->assertJsonPath('data.0.attributes.inStock', true)
        ->assertJsonPath('data.0.attributes.productCategory.id', $group->id)
        ->assertJsonPath('data.0.relationships.productPrices.data.0.id', "/api/catalog/product-prices/{$price->id}")
        ->assertJsonPath('included.0.attributes.amount', ProductPrice::toMajorUnits('USD', (int) $price->price->getAmount()))
        ->assertJsonPath('included.0.attributes.formatted', $price->formattedPrice());
});

it('looks up a product by its translatable slug and by token', function (): void {
    $group = ProductCategoryFactory::new()->active()->create();
    $locale = app()->getLocale();
    $item = ProductFactory::new()->forCategory($group)->create([
        'name' => [$locale => 'Red Rose'],
        'slug' => [$locale => 'red-rose'],
    ]);
    ProductFactory::new()->forCategory($group)->create([
        'name' => [$locale => 'Tulip'],
        'slug' => [$locale => 'tulip'],
    ]);
    $headers = [
        'Accept' => 'application/vnd.api+json',
        'Accept-Language' => $locale,
    ];

    $this->getJson('/api/catalog/products?slug=red-rose', $headers)
        ->assertOk()
        ->assertJsonPath('meta.totalItems', 1)
        ->assertJsonPath('data.0.attributes.id', $item->id);

    $this->getJson("/api/catalog/products?token={$item->token}", $headers)
        ->assertOk()
        ->assertJsonPath('meta.totalItems', 1)
        ->assertJsonPath('data.0.attributes.id', $item->id);

    $this->getJson('/api/catalog/products?search=rose', $headers)
        ->assertOk()
        ->assertJsonPath('meta.totalItems', 1)
        ->assertJsonPath('data.0.attributes.id', $item->id);
});

it('sorts catalog items with the API Platform order filter', function (string $direction, bool $descending): void {
    $group = ProductCategoryFactory::new()->active()->create();
    $firstItem = ProductFactory::new()->forCategory($group)->create();
    $secondItem = ProductFactory::new()->forCategory($group)->create();
    $expectedIds = $descending
        ? [$secondItem->id, $firstItem->id]
        : [$firstItem->id, $secondItem->id];

    $this->getJson("/api/catalog/products?sort[id]={$direction}", ['Accept' => 'application/vnd.api+json'])
        ->assertOk()
        ->assertJsonPath('data.0.attributes.id', Arr::get($expectedIds, 0))
        ->assertJsonPath('data.1.attributes.id', Arr::get($expectedIds, 1));
})->with([
    'newest first' => ['desc', true],
    'oldest first' => ['asc', false],
]);

it('validates and applies the random order filter', function (): void {
    $group = ProductCategoryFactory::new()->active()->create();
    ProductFactory::new()->forCategory($group)->create();

    $this->getJson('/api/catalog/products?random=1', ['Accept' => 'application/vnd.api+json'])
        ->assertOk()
        ->assertJsonPath('meta.totalItems', 1);

    $this->getJson('/api/catalog/products?random=invalid', ['Accept' => 'application/vnd.api+json'])
        ->assertUnprocessable();
});

it('exposes localized tiptap description documents on products and categories', function (): void {
    $document = [
        'type' => 'doc',
        'content' => [[
            'type' => 'paragraph',
            'content' => [['type' => 'text', 'text' => 'Hello']],
        ]],
    ];

    $category = ProductCategoryFactory::new()->active()->create();
    $category->setTranslations('description', ['en' => $document, 'fa' => $document])->save();

    $product = ProductFactory::new()->forCategory($category)->create();
    $product->setTranslations('description', ['en' => $document, 'fa' => $document])->save();

    $this->getJson("/api/catalog/products/{$product->id}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('description.en', $document)
        ->assertJsonPath('description.fa.content.0.content.0.text', 'Hello');

    $this->getJson("/api/catalog/product-categories/{$category->id}", ['Accept' => 'application/ld+json'])
        ->assertOk()
        ->assertJsonPath('description.en', $document)
        ->assertJsonPath('description.fa', $document);
});

it('filters and sorts effective prices before pagination with stable ties and missing prices last', function (): void {
    $group = ProductCategoryFactory::new()->active()->create();
    $factory = ProductFactory::new()->forCategory($group);
    $first = $factory->create();
    $second = $factory->create();
    $zero = $factory->create();
    $missing = $factory->create();
    $first->update(['position' => 40]);
    $second->update(['position' => 30]);
    $zero->update(['position' => 20]);
    $missing->update(['position' => 10]);
    $prices = ProductPriceFactory::new()->forCurrencyCode('USD');
    $prices->forProduct($first)->create(['price' => 50]);
    $effective = $prices->forProduct($first)->create(['price' => 200, 'compare_at_minor_amount' => 500]);
    $prices->forProduct($first)->create(['price' => 900])->delete();
    $otherCurrency = ProductPriceFactory::new()->forProduct($first)->forCurrencyCode('EUR')->create(['price' => 5]);
    $prices->forProduct($second)->create(['price' => 200]);
    $prices->forProduct($zero)->create(['price' => 0]);
    ProductPriceFactory::new()->forProduct($missing)->forCurrencyCode('EUR')->create(['price' => 1]);

    $headers = ['Accept' => 'application/ld+json'];
    $this->getJson('/api/catalog/products?currency=USD&sort[price]=asc&itemsPerPage=2', $headers)
        ->assertOk()->assertJsonPath('totalItems', 4)
        ->assertJsonPath('member.0.id', $zero->id)
        ->assertJsonPath('member.1.id', $first->id)
        ->assertJsonPath('member.1.effectiveProductPrice', "/api/catalog/product-prices/{$effective->id}")
        ->assertJsonPath('member.1.latestProductPrice', "/api/catalog/product-prices/{$otherCurrency->id}");
    $this->getJson('/api/catalog/products?currency=USD&sort[price]=asc&itemsPerPage=2&page=2', $headers)
        ->assertOk()->assertJsonPath('member.0.id', $second->id)
        ->assertJsonPath('member.1.id', $missing->id);
    $this->getJson('/api/catalog/products?currency=USD&sort[price]=desc', $headers)
        ->assertOk()->assertJsonPath('member.0.id', $first->id)
        ->assertJsonPath('member.1.id', $second->id)
        ->assertJsonPath('member.2.id', $zero->id)
        ->assertJsonPath('member.3.id', $missing->id);
    $this->getJson('/api/catalog/products?currency=EUR&minPriceMinor=1&maxPriceMinor=5&sort[price]=asc', $headers)
        ->assertOk()->assertJsonPath('totalItems', 2)
        ->assertJsonPath('member.0.id', $missing->id)
        ->assertJsonPath('member.1.id', $first->id)
        ->assertJsonPath('member.1.effectiveProductPrice', "/api/catalog/product-prices/{$otherCurrency->id}");
    $this->getJson('/api/catalog/products?currency=USD', $headers)
        ->assertOk()->assertJsonPath('totalItems', 4)
        ->assertJsonPath('member.0.id', $missing->id);
    $this->getJson('/api/catalog/products?currency=USD&minPriceMinor=200&maxPriceMinor=200', $headers)
        ->assertOk()->assertJsonPath('totalItems', 2);
    $this->getJson('/api/catalog/products?currency=USD&maxPriceMinor=0', $headers)
        ->assertOk()->assertJsonPath('totalItems', 1)->assertJsonPath('member.0.id', $zero->id);
    $this->getJson('/api/catalog/products?currency=USD&minPriceMinor=50&maxPriceMinor=50', $headers)
        ->assertOk()->assertJsonPath('totalItems', 0);
    $this->getJson('/api/catalog/products?currency=USD&minPriceMinor=200&include=effectiveProductPrice', ['Accept' => 'application/vnd.api+json'])
        ->assertOk()->assertJsonPath('meta.totalItems', 2)
        ->assertJsonFragment(['minorAmount' => 200, 'currency' => 'USD', 'compareAtMinorAmount' => 500]);
});

it('combines default currency price filtering with search stock category and tenant visibility', function (): void {
    $tenant = currentTestTenant();
    app()->instance(CurrencyResolver::class, new class implements CurrencyResolver
    {
        public function available(): bool
        {
            return true;
        }

        public function defaultCode(): string
        {
            return 'JPY';
        }

        public function options(): array
        {
            return ['JPY' => 'Japanese Yen', 'USD' => 'US Dollar'];
        }

        public function activeCodes(): array
        {
            return ['JPY', 'USD'];
        }
    });
    $currency = ProductPrice::defaultCurrencyCode();
    $locale = app()->getLocale();
    $group = ProductCategoryFactory::new()->active()->create();
    $factory = ProductFactory::new()->forCategory($group);
    $attributes = ['name' => [$locale => 'Rose'], 'in_stock' => true];
    $priceFactory = ProductPriceFactory::new()->forCurrencyCode($currency);
    $visible = $factory->create($attributes);
    $effective = $priceFactory->forProduct($visible)->create(['price' => 100]);
    ProductPriceFactory::new()->forProduct($visible)->forCurrencyCode('USD')->create(['price' => 250]);
    $priceFactory->forProduct($factory->create([...$attributes, 'in_stock' => false]))->create(['price' => 100]);
    $priceFactory->forProduct($factory->create(['name' => [$locale => 'Tulip'], 'in_stock' => true]))->create(['price' => 100]);
    $priceFactory->forProduct($factory->create($attributes))->create(['price' => 101]);
    $deleted = $factory->create($attributes);
    $priceFactory->forProduct($deleted)->create(['price' => 100]);
    $deleted->delete();
    $hidden = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->inactive()->create())->create($attributes);
    $priceFactory->forProduct($hidden)->create(['price' => 100]);
    makeCurrentTestTenant();
    $other = ProductFactory::new()->forCategory(ProductCategoryFactory::new()->active()->create())->create($attributes);
    $priceFactory->forProduct($other)->create(['price' => 100]);
    switchToTestTenant($tenant);

    $headers = ['Accept' => 'application/ld+json', 'Accept-Language' => $locale];
    $this->getJson('/api/catalog/products?minPriceMinor=100&maxPriceMinor=100', $headers)
        ->assertOk()->assertJsonPath('totalItems', 3);
    $this->getJson("/api/catalog/products?minPriceMinor=100&maxPriceMinor=100&categoryId={$group->id}&search=Rose&inStock=1", $headers)
        ->assertOk()->assertJsonPath('totalItems', 1)->assertJsonPath('member.0.id', $visible->id)
        ->assertJsonPath('member.0.effectiveProductPrice', "/api/catalog/product-prices/{$effective->id}");
});

it('rejects invalid effective price parameters', function (string $query): void {
    $this->getJson('/api/catalog/products?'.$query, ['Accept' => 'application/ld+json'])->assertUnprocessable();
})->with([
    'negative' => 'minPriceMinor=-1',
    'fraction' => 'maxPriceMinor=1.5',
    'overflow' => 'maxPriceMinor=9223372036854775808',
    'array' => 'minPriceMinor[]=1',
    'empty' => 'maxPriceMinor=',
    'inverted bounds' => 'minPriceMinor=5&maxPriceMinor=4',
    'invalid currency' => 'currency=ZZZ',
    'invalid sort' => 'sort[price]=random',
    'conflicting sort' => 'sort[price]=asc&sort[id]=desc',
]);
