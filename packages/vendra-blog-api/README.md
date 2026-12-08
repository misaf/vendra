# Vendra Blog API

Read-only API Platform resources for Vendra blog content.

## Features

- `GET /api/content/blog-post-categories`
- `GET /api/content/blog-posts`
- Read-only category, post, and multimedia relationships

Dedicated DTO resources expose translated content and stable section or asset references. Providers own Eloquent querying, active visibility, filtering, and pagination.

## Requirements

PHP 8.4+ and Laravel 13.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require misaf/vendra-blog-api
```

The service provider registers the resources and provider automatically.

## Usage

Use `GET /api/content/blog-posts` for the collection and
`GET /api/content/blog-posts/{id}` for a single active post.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-blog-api`.

## License

MIT. See [LICENSE](LICENSE).
