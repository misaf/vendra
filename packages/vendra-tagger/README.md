# Vendra Tagger

Translated, sortable, and tenant-compatible tag management for Vendra applications, with a Filament administration resource built on `spatie/laravel-tags`.

## Features

- Uses Spatie's translated tag names and slugs
- Preserves custom slugs while generating missing slugs from names
- Uses a sortable `position` column in place of Spatie's `order_column`
- Derives optional tenant scoping and assignment from `misaf/vendra-support`
- Provides permission-backed Filament list, create, view, edit, delete, and reorder operations
- Supports configurable Filament panels and navigation groups
- Ships `ModelTagsInput`, `ModelTagsEntry`, and `ModelTagsColumn` so tag-consuming packages share one tags field, entry, and column

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-tagger
php artisan vendor:publish --tag=tags-migrations
php artisan vendor:publish --tag=vendra-tagger-migrations
php artisan migrate
```

Configure Spatie Tags to use the Vendra model in `config/tags.php`:

```php
use Misaf\VendraTagger\Models\Tagger;

return [
    'tag_model' => Tagger::class,
];
```

The package service provider and Filament plugin are auto-discovered. Optionally publish the package configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-tagger-config
php artisan vendor:publish --tag=vendra-tagger-translations
```

Seed the tag-management permissions when the Vendra permission module is installed:

```bash
php artisan vendra-tagger:seed
```

## Usage

Create an ordered, translated tag using the package model.

```php
use Misaf\VendraTagger\Models\Tagger;

$tag = Tagger::findOrCreate('Featured', type: 'product', locale: 'en');
```

Vendra consumers use their reserved types to find available tags.

## Further reading

[Panel configuration, tag types, and consumer integration](docs/tag-integration.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-tagger`.

## License

MIT. See [LICENSE](LICENSE).
