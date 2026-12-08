---
name: vendra-attribute-api-development
description: "Create, modify, review, or test the Vendra Attribute API package in packages/vendra-attribute-api. Use for the Attribute and AttributeValue API Platform resources (`ApiResource` DTOs), State providers, active-resource filtering, provider-neutral product API relationships, query parameters, operations, response fields, read-only behavior, API tests, and AttributeApiServiceProvider wiring."
---

# Vendra Attribute API

## Workflow

- Read this package's `resources/boost/guidelines/core.blade.php` in the package checkout or installed Composer package.
- Use Boost `application-info` and `search-docs` when available. Otherwise, inspect Composer metadata, installed source and existing tests.
- Apply `laravel-best-practices` to Laravel PHP and `pest-testing` whenever tests change.
- Apply `tailwindcss-development` only when changing Blade markup or Tailwind classes.
- Add or update focused Pest coverage, then run `php artisan test --compact --testsuite=vendra-attribute-api` and `composer stan`.

Use `vendra-api-development` for shared API Platform infrastructure, `laravel-best-practices` for Laravel PHP and `pest-testing` when tests change. Before editing, use Laravel Boost to inspect installed versions and search documentation for affected API Platform behavior.

## Boundary And Contract

- Work inside `packages/vendra-attribute-api` with namespace `Misaf\VendraAttributeApi`.
- Reuse `Misaf\VendraAttribute\Models\Attribute` and `AttributeValue`; do not duplicate attribute persistence or polymorphic relationships.
- Expose both the `AttributeResource` (`Attribute`) and `AttributeValueResource` (`AttributeValue`) `ApiResource` DTOs. Preserve the attribute shape (`name`, `description`, `unit`, `position`, `active`) and attribute-value shape (`attribute_id`, `value`, read-only `position`). List/show only active attributes and values belonging to active attributes. Keep raw `attributable_type` and `attributable_id` private.
- Keep the API read-only and non-authorizable; do not add generic mutations.
- Bind the Support `AttributeApiResolver` to `AttributeApiServiceResolver`. Product API integration must consume that provider-neutral contract: product categories expose `attributeValues`, while products expose `attributeValues` and `selectedAttributeValues`; neither API package imports the other.
- Inherit tenant scoping from the domain model and keep the production `Misaf\VendraAttributeApi` namespace free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.

## Change Checklist

- Update both `ApiResource` DTOs, State providers, query parameters, service-provider registration, and tests together.
- Add focused Pest coverage for both resource types, active-resource filtering, fields, filters, pagination, read-only behavior, and resource registration.
- Preserve the architecture expectation that `Misaf\VendraAttributeApi` does not use `Misaf\VendraTenant`.
- Run `php artisan test --compact --testsuite=vendra-attribute-api` and `composer stan`; run Pint when PHP changes.
