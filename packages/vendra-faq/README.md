# Vendra FAQ

Tenant-aware FAQ management for Vendra applications.

## Features

- FAQ categories
- FAQs with translatable content
- Filament resources on the `admin` panel

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

Optional integrations

- `misaf/vendra-tagger` — enables assigning `faq`-typed tags through the shared Support resolver

## Installation

```bash
composer require misaf/vendra-faq
php artisan vendor:publish --tag=vendra-faq-migrations
php artisan migrate
```

Optional translations publish:

```bash
php artisan vendor:publish --tag=vendra-faq-translations
```

The service provider and Filament plugin are auto-registered.

## Usage

Use **FAQ Categories** and **FAQs** in the Filament Content cluster. With
Tagger installed, FAQ forms and tables expose tags of type `faq`.

Create a category in code.

```php
use Misaf\VendraFaq\Models\FaqCategory;

$category = FaqCategory::query()->create([
    'name' => ['en' => 'General'],
    'description' => ['en' => 'General questions'],
    'slug' => ['en' => 'general'],
    'position' => 1,
    'active' => true,
]);
```

Create a question and answer in that category.

```php
use Misaf\VendraFaq\Models\Faq;

Faq::query()->create([
    'faq_category_id' => $category->id,
    'name' => ['en' => 'How do I create an account?'],
    'description' => ['en' => 'Use the register page and verify your email.'],
    'slug' => ['en' => 'how-do-i-create-an-account'],
    'position' => 1,
    'active' => true,
]);
```

Use `Faq::query()->with('faqCategory')` to load questions with their categories.
The demo seeder uses bundled fixtures when model factories are unavailable.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-faq`.

## License

MIT. See [LICENSE](LICENSE).
