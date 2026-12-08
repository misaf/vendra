---
paths:
  - 'packages/*/src/Policies/**'
  - 'packages/*/src/Enums/**'
  - 'app/Policies/**'
---

# Authorization

## Every model gets a string-backed PolicyEnum
Authorization abilities live in a `<Model>PolicyEnum: string` next to the model's package. Cases are TitleCase (`ViewAny`, `ForceDeleteAny`), values are kebab-case ability strings (`view-any-product`). The matching policy returns this enum from `permissionEnum()`.

## Policies compose Authorizes* traits, no base class
A policy is a `final class` with no parent. It composes the `Authorizes*Abilities` traits plus `ResolvesPolicyPermissions` from `Misaf\VendraSupport\Authorization` and implements one method:

    protected static function permissionEnum(): string { return ProductPolicyEnum::class; }

Compose ability groups the resource grants and write explicit methods for hard denies or model-state rules. Include `AuthorizesSandboxMode` where sandbox restrictions apply.
