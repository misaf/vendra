# Storefront customer sessions

[Vendra #266](https://github.com/misaf/vendra/issues/266) and
[Design System #648](https://github.com/misaf/vendra-design-system/issues/648) share this contract.

Laravel owns the customer identity and permissions. The storefront uses a Next.js
backend for frontend on its own domain. The browser sends an opaque session
cookie to Next.js. Next.js uses a server-held Sanctum bearer credential over
TLS. This works independently of the storefront's parent domain and keeps
browser session handling separate from the Laravel panel guards.
[Laravel Sanctum documentation](https://laravel.com/docs/13.x/sanctum)

## Laravel session operations

| Operation | Result |
| --- | --- |
| `POST /api/customers/session` | `201` with an opaque `sessionId` and `expiresAt` after verification of the storefront service credential and the customer's email and password. |
| `POST /api/customers/session/restore` | `200` with `accessToken`, `expiresAt` and `customer` (`id` and `email`) for a valid session in the authenticated storefront's store. Send `sessionId` in the JSON body. |
| `DELETE /api/customers/session/bff` | `204` after revoking the session's credential and deleting its stored record. Send `sessionId` in the JSON body. Calls for an absent session also return `204`. |
| `GET /api/customers/session` | `200` with `id`, `email` and `expiresAt` after Laravel validates the storefront customer credential. |
| `DELETE /api/customers/session` | `204` and revocation of the credential authenticating the request. |
| Missing, expired, revoked or ineligible credential | `401`. The storefront clears the affected browser session. |
| Unresolved store | `404`. Requests to the canonical API host use the configured storefront origin for tenant resolution. |

Send the customer credential as a Sanctum bearer token for the `GET` and `DELETE`
operations on `/api/customers/session`. Successful session replies
carry `Cache-Control: private, no-store`. The credential has an explicit expiration
and a session-only ability. Laravel resolves tenancy before authenticating the
credential and verifies that the owner is a verified, enabled customer in that
tenant. Staff identities and tenantless accounts stay in their existing guards.
Password and email changes and tenant-account disabling revoke storefront
credentials. The session-only ability cannot read or modify commerce resources.

## Sign-in and rollout

On the canonical API host, send issuance, restoration and BFF revocation requests over HTTPS with the
configured HTTPS storefront `Origin` and the storefront service credential as
`Authorization: Bearer …`. The issuance body contains `email` and `password`. Laravel
binds the service credential to the resolved store and verifies the customer's
password under a row lock. Unknown customers, invalid credentials and
ineligible accounts receive a generic `401`. The issuer returns `429` when the
account or request rate limit is reached. Customer credentials expire after
one hour and are scoped to restoration and revocation.

## Storefront credential provisioning

For managed storefronts, set `STOREFRONT_MANAGED_BFF_STORE_IDS` to a
comma-separated list of store IDs, such as `12,34`. Use a storefront image
with the browser session client and configure the canonical HTTPS API URL.
The setting defaults to empty. Apply the migration and reload the shared
platform configuration before reconciling the selected stores. On deploy or
reconciliation the worker creates a random credential, encrypts it in the
storefront deployment row and injects it as `VF_BFF_SECRET` when creating the
container. Retries and container replacements reuse the credential. For a
store on the list, Laravel accepts the credential when its deployment is
expected to be running.

For independently operated storefronts, configure a distinct random 32-byte
secret encoded as 64 lowercase hex characters. Inject it as `VF_BFF_SECRET`
on the storefront and supply its lowercase SHA-256 digest under that store ID
in Laravel's `STOREFRONT_BFF_SECRET_HASHES` JSON map. This path applies to stores
outside the managed list.

Restrict runtime inspection to platform operators. The runtime environment is
visible to users with container-engine access. Keep authorization headers,
request bodies and session responses out of access logs and tracing.

Browser sign-in, restoration and sign-out are implemented in
[Design System #702](https://github.com/misaf/vendra-design-system/pull/702).
Registration, password recovery, verification and profile editing have
separate storefront contracts.

## Durable sessions

Apply the Laravel migration before enabling the storefront transport. Laravel
stores the store ID, a digest of the opaque session ID and an encrypted copy of
the bearer credential in its database. Storefront containers only need access
to the canonical HTTPS API. A replacement storefront container can restore an
active session using the same store configuration and session ID. Laravel
instances sharing this database must use the same `APP_KEY`. Retain previous
keys during a key rotation while sessions encrypted with them can still be active.
Credential revocation deletes the associated session record. Laravel's scheduler
runs Sanctum's expiration cleanup daily and removes records for credentials
that expired at least 24 hours earlier.

Next.js uses a Secure, HttpOnly, host-only cookie with SameSite=Lax, rotates the
session identifier on successful authentication, and enforces same-origin checks
for browser mutations. The bearer credential stays on the server. Sign-out
revokes the session and expires the cookie. When the session expires or Laravel
rejects it, customers must sign in again.

Before enabling wishlist, order history or checkout, verify complete sign-in and
sign-out from a staging storefront in English and Persian. Confirm SSR restoration,
host and tenant isolation, ownership, expiry, revocation and rejection of
cross-origin mutations. Introduce the minimum additional credential abilities
alongside the operations that enforce them.
