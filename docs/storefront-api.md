# Storefront API

The host exposes the package-owned API Platform resources below `/api` and
publishes OpenAPI documentation at `/api/docs`. The host frontend uses the
[`window.api` fetch client](../resources/js/bootstrap.js).
Domain endpoints use `/api/{admin-navigation-group}/{model-resource}` so the
public API follows the Filament admin structure, for example
`/api/catalog/products`.

### Effective catalog prices

`GET /api/catalog/products` supports `currency` (a supported currency code,
defaulting to the store currency), inclusive `minPriceMinor` and `maxPriceMinor`
(nonnegative integers in that currency's minor units), and
`sort[price]=asc` or `sort[price]=desc`. The newest non-deleted price row by ID
in the selected currency determines the selling amount, matching purchase
quotes. Compare-at amounts never determine the range or order.

Price filters combine with category, stock, and localized search before
pagination. Products without a price in the selected currency remain visible
when no range is supplied and sort last in either direction. Equal prices sort
by ascending product ID. Price sorting is exclusive of other sort parameters
and random ordering. Reversed bounds and invalid parameters return HTTP 422.

The `effectiveProductPrice` relationship identifies the selected price or is
null when unavailable. Request `include=effectiveProductPrice` with JSON:API
or follow the price resource reference in JSON-LD. The existing
`latestProductPrice` relationship continues to identify the newest price across
all currencies. Product details and featured products expose the effective
price in the default store currency.

## Storefront settings

See [storefront configuration and capability decisions](storefront-configuration.md)
for ownership, multilingual opt-in, compatibility and provider contract guidance.

`GET /api/storefront/settings` exposes the active tenant's public trust
seals. Each entry contains its kind, exact verification URL, and image URL.
Store administrators manage the entries on the Storefront settings page.

## Storefront analytics

Set the storefront collector URL to `/api/storefront/analytics` on the canonical
API host. A configured storefront origin can post a JSON object with up to 20
consented `events` in a request of at most 64 KiB. Each event includes `event`,
`at` (the UTC timestamp from `Date.toISOString()`), `language`, and an ISO
currency code. Purchase events also include their `transaction_id`. The
collector writes only fields defined for that event under the resolved store
and returns HTTP 204. Keep consent gating in the storefront before sending.

Pass the `JSON.stringify()` result directly to `navigator.sendBeacon()` so the
browser sends it as `text/plain;charset=UTF-8` without a CORS preflight. For
`fetch()`, the collector also accepts `application/json`.

## Counter cart handoffs

Use `POST /api/sales/cart-handoffs` to issue a token for up to 20 product
selections. Send `lines` containing numeric `productId` and `quantity` values
and, optionally, a `currencyCode`. Keep the returned token private until
sharing it with the customer. It expires after 15 minutes.

The customer submits the token in the JSON body to
`POST /api/sales/cart-handoffs/redeem` with normal storefront authentication.
A successful redemption creates a separate cart and returns its `cartToken`,
currency, and line prices in minor units. Existing carts keep their contents.
Redemption checks live prices and stock and consumes the token. Checkout still
owns stock deduction.
