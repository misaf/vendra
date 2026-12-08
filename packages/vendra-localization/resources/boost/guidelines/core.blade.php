## Vendra Localization

The `misaf/vendra-localization` package resolves the request locale for Laravel applications through a configurable chain of resolvers and locale middleware.

- Keep localization code inside `packages/vendra-localization` using the `Misaf\VendraLocalization` namespace.
- This package owns the `Contracts\LocaleResolver`, the resolver chain (`ChainLocaleResolver`, `AcceptLanguageLocaleResolver`, `QueryLocaleResolver`, `RouteLocaleResolver`, `UserLocaleResolver`), the `vendra.locale` middleware, `ProvidesVaryHeaders`, and `LocalizationServiceProvider`.
- Keep locale resolution generic and framework-level; do not embed domain-model assumptions. It has no domain models.
- Keep the module tenant-agnostic: never reference a concrete tenant provider such as `Misaf\VendraTenant`.
- Keep the resolver chain order and the `Vary` header behavior intentional and covered by tests; document precedence when adding a resolver.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus `arch()->expect('Misaf\VendraLocalization')->not->toUse('Misaf\VendraTenant')`.
