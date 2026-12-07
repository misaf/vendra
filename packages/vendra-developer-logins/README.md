# Vendra Developer Logins

Local-only developer login shortcuts for Vendra Filament panels.

## Features

- Registers developer login options on configured Filament panels
- Restricts selectable users by role
- Supports switching users during local development
- Remains disabled outside Laravel's `local` environment

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

## Installation

```bash
composer require --dev misaf/vendra-developer-logins
php artisan vendor:publish --tag=vendra-developer-logins-config
```

## Usage

Configure the eligible panels, role, credential column, and label column in `config/vendra-developer-logins.php`.

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-developer-logins`.

## License

MIT. See [LICENSE](LICENSE).
