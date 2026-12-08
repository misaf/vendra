## Vendra Affiliate API

The `misaf/vendra-affiliate-api` package exposes the public referral lookup surface for `misaf/vendra-affiliate` through API Platform for Laravel.

- Keep API code inside `packages/vendra-affiliate-api` using the `Misaf\VendraAffiliateApi` namespace; keep affiliate persistence and workflows in `misaf/vendra-affiliate`.
- Treat the API as public. Referral-code lookup is read-only and exposes active affiliates only, returning just the referral code and creation timestamp; never expose users, commission terms, payouts, or other financial data. The only write is the public, throttled, validated referral-visit endpoint (`POST /marketing/affiliate-clicks`), which delegates to the `misaf/vendra-affiliate` domain action, returns `204`, and serializes no output.
- Keep the active-affiliate constraint in the State provider query so collection, filtered, and individual-resource operations enforce the same visibility rule.
- Keep the `#[ApiResource]` DTOs, State providers/processors, query-parameter and `FormRequest` validation, and operation routes synchronized when the API Platform shape changes.
- Inherit tenant isolation from the Affiliate model and keep production API code free of `Misaf\VendraTenant` and API tenant toggles. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Cover public field visibility, active/suspended behavior, filters, and resource operations with focused Pest tests.
- Keep `tests/ArchTest.php` enforcing the PHP, security, and Laravel presets plus `not->toUse('Misaf\VendraTenant')`.
