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
| `GET /api/customers/session` | `200` with `id`, `email` and `expiresAt` after Laravel validates the storefront customer credential. |
| `DELETE /api/customers/session` | `204` and revocation of the credential authenticating the request. |
| Missing, expired, revoked or ineligible credential | `401`. The storefront clears the affected browser session. |
| Unresolved store | `404`. Requests to the canonical API host use the configured storefront origin for tenant resolution. |

Send the backend credential as a Sanctum bearer token. Successful session replies
carry `Cache-Control: private, no-store`. The credential has an explicit expiration
and a session-only ability. Laravel resolves tenancy before authenticating the
credential and verifies that the owner is a verified, enabled customer in that
tenant. Staff identities and tenantless accounts stay in their existing guards.
Password and email changes and tenant-account disabling revoke storefront
credentials. The session-only ability cannot read or modify commerce resources.

## Sign-in and rollout

The Laravel issuance action verifies the existing customer's password under a
row lock. Only the server-side sign-in integration should invoke it. This
increment exposes restoration and revocation. Registration, login, recovery,
verification and profile editing still need storefront endpoints and release
verification.

Storefront containers attach to the public reverse-proxy network. The platform's
Redis service is on a separate internal network. A production session store must
survive storefront replacement and be reachable by every instance serving that
store. Evaluate using a narrowly scoped Laravel service to hold BFF session
records on the platform's private storage. This avoids extending Redis access to
storefront containers. Verify staging topology and service authentication before
choosing the storage implementation and session lifetime.

Next.js should use a Secure, HttpOnly, host-only cookie with SameSite=Lax, rotate
the session identifier on successful authentication, and enforce same-origin
checks for browser mutations. Store the bearer credential and its expiry on the
server. Clear scoped browser state and invalidate the local session on sign-out,
expiry or authoritative rejection. Start with reauthentication at expiry and
evaluate renewal after staging verifies the session lifecycle.

Before enabling wishlist, order history or checkout, verify complete sign-in and
sign-out from a staging storefront in English and Persian. Confirm SSR restoration,
host and tenant isolation, ownership, expiry, revocation and rejection of
cross-origin mutations. Introduce the minimum additional credential abilities
alongside the operations that enforce them.
