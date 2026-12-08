## Vendra Delivery API

The `misaf/vendra-delivery-api` package owns API Platform resources (`ApiResource` DTOs), state providers and processors, and service-provider wiring for `misaf/vendra-delivery`.

- Keep delivery API code inside `packages/vendra-delivery-api` using the `Misaf\VendraDeliveryApi` namespace.
- Keep delivery models, migrations, factories, policies, seeders, zone matching, scheduling rules, and Filament UI in `misaf/vendra-delivery`; this package only serializes and routes them.
- Expose `/delivery/zones`, `/delivery/schedule`, and `/delivery/quotes`. Zones and the schedule are read-only; quoting is a `POST` because a pin is an input, not a lookup key.
- Keep quoting free of writes: it reserves nothing, so a storefront may call it on every drag of the map pin. Throttle it instead.
- Serialize translatable names as locale maps and amounts as integers in minor units alongside their `currencyCode`.
- Never let a client supply a fee. Fees come from the matched band; `requiresQuote` tells the storefront the studio prices that address by hand.
- Restrict collections to active bands and active windows in the links handler, not in the DTO.
- Do the Eloquent querying, hydration, and pagination in the state provider, not the DTO.
- Rely on the delivery models' support-layer tenant scope and keep production API code free of `Misaf\VendraTenant`. Feature tests may use a concrete tenant factory solely to establish tenant context.
- Keep Pest architecture tests and focused resource/state-provider tests current.
