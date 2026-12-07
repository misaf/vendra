# Vendra

Vendra is a modular Laravel 13 application for commerce, content, and customer
management. This Composer monorepo contains the host application and its
packages. The host includes a store administration panel, a cross-tenant
platform console, a reseller panel, and APIs for storefront clients.

## Requirements

- PHP 8.4+ and Composer
- Node.js 24 and npm
- MySQL and Redis for the default application configuration

## Quick start

Create a local MySQL database and start Redis. Copy the environment file in a
fresh checkout and set the connection values before running setup. For an
HTTP-only development server, set `APP_ENV=local`,
`APP_URL=http://localhost:8000`, and `SESSION_SECURE_COOKIE=false`.

```bash
cp .env.example .env
# Set the local database and Redis connection values in .env.
composer setup
composer dev
```

`composer setup` installs dependencies, generates the application key, runs
migrations, and builds frontend assets. `composer dev` starts the web server,
queue listener, logs, and Vite.

Run `php artisan db:seed` to initialize platform plans, currencies, payment
gateways, and the first console user. Use the [estate setup](docker/stacks/README.md)
for local domain routing and TLS.

## Documentation

- [Package catalog and setup guides](docs/packages.md)
- [Contributor workflow and backports](CONTRIBUTING.md)
- [Storefront API integration](docs/storefront-api.md)
- [Docker image and estate setup](docker/README.md)
- [GitHub automation for maintainers](docs/github-automation.md)
- [Release history](CHANGELOG.md)

## License

MIT. See [LICENSE](LICENSE).
