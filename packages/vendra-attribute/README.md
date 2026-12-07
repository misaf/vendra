# Vendra Attribute

Reusable attribute definitions and polymorphic values for Vendra applications.

## Features

- Reusable attribute definitions with optional units
- Polymorphic values that can belong to products or any other Eloquent model
- Automatic tenant scoping through `misaf/vendra-support` when a tenant resolver is available
- Global operation when tenancy is not installed or enabled
- Sortable attributes and values
- Soft deletes
- Filament resource on configured panels
- English, German, and Persian translations

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

Optional integrations

- `misaf/vendra-tagger` — enables assigning `attribute`-typed tags through the shared Support resolver

## Installation

```bash
composer require misaf/vendra-attribute
php artisan vendor:publish --tag=vendra-attribute-migrations
php artisan migrate
```

Optional configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-attribute-config
php artisan vendor:publish --tag=vendra-attribute-translations
```

The service provider and Filament plugin are auto-registered.

## Usage

Add `HasAttributeValues` to an Eloquent model and attach a value through
`$model->attributeValues()`. Product forms detect this package through Vendra
Support when Product and Attribute are both installed. With a tenant provider,
the resolver scopes attribute definitions and values to the current tenant.

## Further reading

[Defining attributes, model integration, and permissions](docs/attributes.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-attribute`.

## License

MIT. See [LICENSE](LICENSE).
