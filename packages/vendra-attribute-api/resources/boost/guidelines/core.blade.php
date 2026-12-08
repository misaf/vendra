## Vendra Attribute API

The `misaf/vendra-attribute-api` package exposes active attributes and their values from `misaf/vendra-attribute` through API Platform for Laravel.

- Keep API code inside `packages/vendra-attribute-api` using the `Misaf\VendraAttributeApi` namespace; keep models and persistence in `misaf/vendra-attribute`.
- Expose both the `AttributeResource` (`Attribute`) and `AttributeValueResource` (`AttributeValue`) `ApiResource` DTOs. Keep the operations read-only and synchronize the DTOs, state providers, query parameters, and tests when either contract changes.
- Preserve the attribute shape (`name`, `description`, `unit`, `position`, `active`) and the attribute-value shape (`attribute_id`, `value`, read-only `position`). List/show only active attributes and values belonging to active attributes; do not expose polymorphic type/ID internals.
- Bind `AttributeApiResolver` to this package's provider-neutral resolver so product APIs can obtain the attribute-value resource without importing this package. Product categories expose `attributeValues`; products expose `attributeValues` and `selectedAttributeValues`.
- Keep endpoints read-only and non-authorizable; do not add mutations without an authorization design and tests.
- Keep both resource families' DTOs, state providers, query parameters, service-provider registration, filters, and tests synchronized.
- Inherit tenant isolation from `AttributeValue` and keep production API code free of `Misaf\VendraTenant` and API tenant toggles. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep `tests/ArchTest.php` enforcing the PHP, security, and Laravel presets plus `not->toUse('Misaf\VendraTenant')`.
