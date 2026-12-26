# Storefront configuration and capability decisions

This decision covers [Vendra #285](https://github.com/misaf/vendra/issues/285)
and informs [Design System #723](https://github.com/misaf/vendra-design-system/issues/723).
The target is one shared storefront with interchangeable demo and Laravel
providers. The inventory describes current behavior; the decisions describe
the target. This document changes no runtime behavior.

## Ownership and current configuration

A Store is the tenant. A managed storefront deployment belongs to one Store.
The Console operates across stores outside tenant middleware. Preserve its
operator authorization and the existing tenant-admin Storefront settings page.

| Area | Existing source and delivery | Decision |
| --- | --- | --- |
| Store name, description, trust seals | Tenant GeneralSettings; admin Storefront settings; GET /api/storefront/settings exposes trust seals | Store-level settings, authorized merchant edits |
| Storefront names, contact, location and social details | StorefrontDeployment configuration; StorefrontConfigurationMap and StorefrontProvisionRequest::publicProfile(); VF_STOREFRONT_PROFILE | Storefront-level public configuration, existing management workflow |
| Currency and time zone | Store currency/default currency and time zone; deployment price currency | Laravel authority; format authoritative prices without sample conversion rates |
| Journal | Persisted configuration.journalEnabled; Console create/redeploy forms; VF_JOURNAL_ENABLED; default off | Preserve existing opt-in and redeployment behavior |
| Languages | Tenant Language records, active/default flags, TranslationLocales and TenantLocaleResolver; localized deployment names | Reuse tenant language inventory; persist explicit storefront locale selection where existing data cannot express it |
| Branding and wording | Deployment OG image and locale message overrides; Design System store-config.js and generated semantic themes | Validated storefront presentation settings |
| Navigation, merchandising and section ordering | Design System sample configuration; Laravel catalog, featured-products and content APIs | Storefront presentation settings reference published tenant content |
| Wishlist, ordering, order history, newsletter | VF_WISHLIST_ENABLED, VF_ORDERING_ENABLED, VF_ORDER_HISTORY_ENABLED, VF_NEWSLETTER_ENABLED; Journal additionally has persisted intent | Operator rollout controls remain compatible while merchant intent is persisted incrementally |
| Frontend locale overrides | VF_TENANT_LOCALE_SETTINGS and build-time NEXT_PUBLIC_VF_STOREFRONT_LOCALES and NEXT_PUBLIC_VF_STOREFRONT_DEFAULT_LOCALE; legacy en/fa default | Preserve effective existing settings when migrating to authoritative store settings |
| Image, domain, slug, networking, API address, TLS, BFF secret | Deployment record, StorefrontSettings and StorefrontContainerDefinitionFactory | Console/operator infrastructure; credentials remain server-side |

Evidence: [store package](../packages/vendra-store/README.md),
[configuration mapper](../packages/vendra-store/src/Support/StorefrontConfigurationMap.php),
[provision request](../packages/vendra-store/src/Support/StorefrontProvisionRequest.php),
[container definition](../packages/vendra-store/src/Support/StorefrontContainerDefinitionFactory.php),
[admin settings](../app/Filament/Admin/Pages/ManageStorefrontSettings.php),
[language resolver](../packages/vendra-language/src/Localization/TenantLocaleResolver.php),
[Design System storefront architecture](https://github.com/misaf/vendra-design-system/blob/master/docs/STOREFRONT.md)
and [runtime mode](https://github.com/misaf/vendra-design-system/blob/master/src/platform/server/catalog-mode.ts).

Preserve public profile provisioning (#244) and Journal persistence (#264).
The profile is an allowlist, and the current public settings endpoint exposes
trust seals only. An available settings endpoint does not establish that other
settings already have an HTTP contract.

## Initial merchant customization scope

Console manages configuration and capability intent, with authorized tenant-admin
editing retained. Laravel owns persistence, validation and effective capabilities.
Next.js selects providers at composition boundaries. Design System owns reusable
visual primitives and semantic tokens; feature modules own commerce and content.

| Setting | Scope and validation |
| --- | --- |
| Identity, brand assets, contact and social | Storefront; validate asset ownership, URL schemes, media type, alternative text and localized name; allow clearing optional fields |
| Theme | Storefront; supported themes and constrained semantic token overrides, accessible contrast and readable LTR/RTL presentation |
| Navigation | Storefront; localized labels and ordering of supported destinations or published store-owned content; validate references and safe links |
| Homepage | Storefront; ordered list of supported shared section identifiers, visibility and validated data references |
| Merchandising | Storefront; published tenant product/category references or existing featured-product sources; Laravel confirms prices and stock |
| Optional features | Storefront intent subject to effective capability rules |
| Languages | Store-level default and enabled locale selection, shared by its storefront domains |

Implement each setting only when the consuming workstream needs it. Theme and
section identifiers belong to the relevant feature. Scope excludes arbitrary
HTML/JS/CSS, tenant-specific source forks, a general page builder and a generic
plugin framework.

## Shared public configuration contract

The following are normalized semantics for #723, not a new HTTP response schema.
Use feature-owned strict TypeScript contracts and existing wire decoders.

| Field | Semantics |
| --- | --- |
| Schema version | Version of public configuration semantics; retain legacy contracts |
| Configuration revision | Opaque revision scoped to the store/storefront, changed by effective public configuration edits |
| Profile | Existing allowlisted localized name and address/contact/social fields; explicitly cleared values stay empty |
| Localization | Effective defaultLocale, ordered unique enabledLocales and multilingual capability |
| Capabilities | Explicit per-feature availability and reasons; older clients ignore unknown capability IDs |
| Feature settings | Optional validated settings for supported shared components; absence uses safe presentation without fabricated content |

Example single-language policy: `{"defaultLocale":"fa","enabledLocales":["fa"],"multilingual":false}`.
Example bilingual policy: `{"defaultLocale":"fa","enabledLocales":["fa","en"],"multilingual":true}`.
These represent normalized values; storage and wire names are decided in the
implementing section. Demo fixtures represent the same shapes.

### Effective capabilities

Availability requires compatible installed/enabled packages, registered supported
API operations, store intent and operational prerequisites. Rollout gates may
restrict availability. Customer-specific authorization is separate and checked
by Laravel on every protected read/write.

| Capability | Existing Laravel evidence | Effective prerequisites |
| --- | --- | --- |
| Catalog, search, categories, detail | vendra-product-api catalog products/categories, prices and stock | Accessible store, supported published catalog API; honest empty/errors |
| Featured merchandising | /api/catalog/featured-products and catalog categories | Available catalog and published selection; omit absent configured section |
| Journal | vendra-blog-api /api/content/blog-posts, persisted flag | Storefront opt-in, supported blog API and compatible rollout; off for new stores |
| FAQ, policies and other content | vendra-faq-api /api/content/faqs; vendra-custom-page-api /api/content/custom-pages | Supported published tenant content; verify individual policy references |
| Contact and wedding inquiries | vendra-inquiry-api /api/support/inquiries | Supported validated submission and configured form intent |
| Newsletter | vendra-newsletter-api /api/marketing/newsletter-subscriptions | Merchant opt-in, supported API and compatible rollout |
| Customer account | [Storefront customer session](storefront-customer-session.md) | Store-scoped BFF and session operations; account permissions checked separately |
| Saved items | vendra-wishlist-api /api/customers/wishlists and /api/customers/saved-items | Enabled compatible operations and authenticated customer for protected actions |
| Cart and offline checkout | vendra-cart-api /api/sales/carts; vendra-order-api /api/sales/checkout; vendra-delivery-api /api/delivery/quotes and /api/delivery/schedule | Ordering intent, compatible cart/order APIs, required identity, valid delivery and supported offline payment; Laravel confirms price, quantity, stock and order idempotency |
| Order history/tracking | vendra-order-api /api/sales/orders | Supported reads and scoped customer authorization |
| Trust seals | GET /api/storefront/settings | Valid published tenant seals; hide empty section |
| Analytics | POST /api/storefront/analytics | Configured collector, resolved store and consent; evolution belongs to #732 |

These resource families are present in source. Operation details and actual
deployment availability must be verified by the consuming workstream. Preserve
working integrations and existing rollout flags until a compatible migration is
verified. Do not infer capabilities by probing privileged endpoints.

Distinguish enabled, disabled by store/rollout policy, and unsupported by the
deployed backend. Reads separately distinguish successful data, empty, failed,
malformed or unauthorized results. Writes may also report validation, conflict
or expired session. Missing settings cannot enable a new integration. Request
failure alone does not establish unsupported capability.

Future package features use existing domain settings, actions, API resources,
provider registrations and neutral integration contracts (such as
CurrencyIntegration and AttributeIntegration) as appropriate. Frontend feature
contracts, both providers and conformance tests evolve together. Avoid a global
provider framework.

## Multilingual opt-in

New stores begin with one supported default storefront language. A merchant may
opt into additional supported locales. Validate canonical locale identifiers
against the tenant's active language inventory and the UI's supported languages.
Require a unique nonempty enabled set, a default in that set, and exactly one
effective locale in single-language mode. Reuse existing language records and
their active default invariant. Where existing records cannot distinguish
storefront participation, persist the storefront selection and opt-in alongside
tenant settings without duplicating translation content or changing admin
language availability.

A Persian-only store requires only Persian storefront content, with RTL direction,
locale formatting and no language switch. Enabling another language requires
supported UI translations and valid required localized identity/navigation
content. Optional untranslated content may use the approved store default when
the feature allows fallback; otherwise omit it or show a localized unavailable
state. Preserve fallback provenance where relevant to SEO. Never substitute
demo translations.

Existing deployments must retain their effective languages and default. Before
making the persisted policy authoritative, inventory explicit legacy overrides
and record effective settings, using the current legacy behavior where the new
field is absent. A legacy en/fa deployment remains bilingual; absence of a new
field does not indicate opt-out. Escalate ambiguous existing settings to an
authorized operator before switching that store. New explicitly configured
stores have no dependency on the old bilingual default.

Validate default and enabled set changes atomically; reject duplicate, empty,
unsupported and disabled-default selections. Preserve stored translations when
a locale is disabled. Generate language switches, canonical links and alternates
from effective settings. Maintain existing URL formats and legacy product/Journal
routes. Disabled previously supported locale links should use the existing
locale routing mechanisms to redirect to the enabled default with the same resource identity
and safe query parameters where resolvable. Missing resources remain missing;
unsupported locale handling follows established routing. Verify these cases in
#723/#724 without reopening #731.

## Delivery, precedence and compatibility

1. Laravel validates and persists store settings and deployment configuration
   with the correct scope. Compose an explicit public allowlist using existing
   provisioning; extend it only with approved settings. Persisted store intent
   overrides local presentation defaults; infrastructure and deliberate rollout
   gates remain operator-controlled. Authorization and business rules remain
   authoritative regardless of presentation configuration.
2. Keep the existing deployment fingerprint, reconciliation and after-commit
   forced redeployment flow for snapshot changes. Settings take effect when the
   replacement is healthy; report pending/failed deployment to operators.
   Consider a tenant-scoped read contract only where a change needs to take
   effect without redeployment or an existing settings read can serve it.
   Prefer extending the existing endpoint once the required contract is proven.
3. Explicit intended live mode must fail safely on invalid/missing API base or
   origin. Missing credentials disable protected operations. Static demo export
   stays demo; no live failure selects demo. Preserve compatible legacy mode
   configuration while migrating existing deployments.
4. Provisioned snapshots are replaced by revision through redeploy. Start
   API-derived configuration with request-scoped reads. Any shared cache must
   include resolved store, storefront where applicable, locale, schema and
   revision and invalidate after successful edits. A last-known valid public
   snapshot may serve a bounded outage within its own tenant/revision, but does
   not authorize new capabilities or actions. Unknown/invalid settings fail
   closed for affected features. Never share a cache across stores.
5. Public catalog/content cache keys include tenant, locale, query, filters,
   sorting and pagination. Displayed prices/stock are informational until
   confirmed by Laravel. Customer, cart, order and checkout reads are private
   and non-shared; every operation validates current session and tenant.
   Cached price, stock or delivery data cannot authorize an order.
6. Prefer additive optional fields and capability identifiers. Unknown fields
   are ignored; unknown enum values fail affected operations safely. Missing
   optional capabilities are closed except established documented legacy behavior.
   Required semantic changes need an explicit version and coordinated rollout.
   Preserve legacy profile and Journal exports for compatible older images.
   Derive a public revision from public state; the existing deployment
   fingerprint includes secret-derived state and stays internal.
7. Upgrade compatible readers and migrations before enabling new fields.
   Rollback to a compatible image reuses persisted settings and legacy exports;
   older writers must preserve unfamiliar fields. Document incompatible rollback
   before enabling a feature. Revoking permission or business availability takes
   effect in Laravel immediately, independent of pending redeploy.

## Permission, audit and validation

Console operations explicitly identify and authorize the target store, since
Console runs outside tenant middleware. Tenant-admin edits scope to the current
store and reseller operations to owned stores. Review operation-specific
permissions before enabling new editing surfaces. Customer authorization and
business validation remain in Laravel domain actions/API operations.

Validate all public settings before persistence. Constrain asset URLs, themes,
semantic token values, navigation destinations and localized labels; reject
cross-store references or unsafe URLs. Check screen reader labels, keyboard
focus, contrast and RTL behavior on shared components. Empty public fields stay
empty; malformed fields are reported and omitted or fail the affected feature.

Reuse domain action/settings audit mechanisms where available. New configurable
operations require tenant-scoped audit records with actor, target, changed
settings and timestamp, excluding sensitive values. Verify deployment
configuration audit coverage before claiming it exists. Public contracts
exclude admin-only values, secrets, billing and operational logs.

## Confirmed gaps and coordination

| Evidence of gap | Follow-up owner |
| --- | --- |
| StorefrontConfigurationFields requires en/fa at creation; ManageStorefrontSettings requires every installed language; provision request exports no effective locale policy | Vendra store/language/admin work, separately approved before #723 consumes new persisted settings |
| Design System server locale loader currently falls back to local configuration without a store override | #723 provider slice with explicit legacy and new locale compatibility |
| VF_API_BASE absence selects sample behavior in catalog-mode.ts and store-config.js | #723 explicit intended live mode and failure tests |
| Only profile and Journal intent are provisioned; other listed flags are operator-controlled and public settings expose trust seals | Keep integrations working; identify actual desired merchant toggles and prerequisite gaps by feature before proposing changes |
| Local sample theme/navigation/home configuration lacks a general authoritative public tenant presentation contract | #724, #725 and #730 use existing data and constrained settings; confirm fields with each consumer before opening backend work |

No speculative new endpoint or package is required for the foundation. The
first #723 slice should normalize profile and localization, use demo and Laravel
providers, reuse current wire contracts, and distinguish missing and malformed
settings from valid empty values. It should establish a feature-owned contract,
strict TS, conformance harness, transitive import-boundary checks, and bilingual
responsive CI. Publish the full route/capability matrix there, with dependency
evidence for later sections. Follow #724 header/navigation, #725 home, #726
catalog, #727 product detail, #728 content and #729 commerce in order. Coordinate
theme components with #730/#733 and performance/consent with #732. #717 closes
only after same-revision demo/Laravel parity verification. Offline payments only;
Vendra #96/#106 and Design System #441 remain outside this roadmap.

## Acceptance and verification

Existing coverage to preserve includes
[ManageStorefrontSettingsTest](../tests/Feature/ManageStorefrontSettingsTest.php),
[StorefrontSettingsApiTest](../tests/Feature/StorefrontSettingsApiTest.php),
[LanguageDefaultsTest](../packages/vendra-language/tests/Feature/LanguageDefaultsTest.php),
[StorefrontProvisioningTest](../packages/vendra-store/tests/Feature/StorefrontProvisioningTest.php)
and [DesignSystemStorefrontIntegrationTest](../packages/vendra-store/tests/Feature/DesignSystemStorefrontIntegrationTest.php).
The latter tests real container replacement using a controlled backend fixture.
Separate real Laravel integration verification from deterministic provider tests.

| Scenario | Expected verification with implementing PR |
| --- | --- |
| Independent English-only and Persian-only stores | Exactly one enabled locale each, correct direction and defaults, no language switch or required second-language name |
| Existing bilingual store upgrades | Both existing languages and the default preserved, old links working, no translation loss |
| Enable/disable and change default | Validate sets and reject invalid changes; retain translations and redirect disabled locale links correctly |
| Two stores, one edits or clears public details | Other store unchanged; cleared data absent; public response contains only allowlisted values |
| Missing dependency, disabled feature, expired customer | Distinct unsupported, disabled and unauthorized states; no fabricated live success |
| Store/rollout allows offline ordering | Laravel confirms customer scope, delivery, stock, price and idempotent submission; unsupported actions unavailable |
| Redeploy after settings edit, failed deploy, compatible rollback | Persisted state survives, revision changes correctly, explicit status, legacy compatible profile and flags retained |
| Cross-store authentication, cache or content reference | Denial and isolation; authorized edits are attributable, no secrets exposed |
| Invalid profile, theme or navigation | Safe localized state, no demo fallback, accessible supported UI |
| Same deterministic fixtures in both providers | Shared semantic result and UI, English/Persian, desktop/mobile; separate real Laravel smoke checks |

The current change is documentation only. Runtime regression scenarios apply to
the subsequent separately approved implementation PRs. Verify links, source
claims and the decisions against #723 before finalizing this foundation.
