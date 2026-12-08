# Vendra estate

The estate runs Traefik, the Vendra platform services, and an optional
marketing site. Run [`bin/vendra`](bin/vendra) on the host to bring up the
stack. Use `bin/vendra artisan` for application commands after it starts.
The [image guide](../README.md) covers the platform image and its release tags.

## Quick start

```sh
cp .env.example .env
cp docker/stacks/.env.example docker/stacks/.env
# Set APP_KEY and DB_PASSWORD in .env.
# Set BASE_DOMAIN, DB_ROOT_PASSWORD, and VENDRA_PLATFORM_IMAGE in docker/stacks/.env.
docker/stacks/bin/vendra config
docker/stacks/bin/vendra up
```

Generate a persistent Laravel key for a fresh estate with
`php artisan key:generate --show` from an installed host. Pick an image tag
for the intended release and replace the example database passwords.

Keep application settings, runtime selection, and the storefront network in
the root `.env`. Keep domains, image tags, the host socket, published ports, database
administration, and TLS in `docker/stacks/.env`. Compose sets container service
addresses such as `DB_HOST=mysql`. The CLI rejects keys in both files.

Set `VENDRA_ENV_FILE` to select a non-default application environment and
`VENDRA_DOCKER_ENV_FILE` to select a non-default estate environment.

`vendra config` is a read-only preflight. It reports both active environment
files, runtime, domain, enabled stacks, and network state without printing
secrets. The CLI parses the few host-side values it needs as dotenv data; it
never executes either file as a shell script. `vendra up` runs the same validation
before changing anything.

`up` creates the network and state directory, then starts the proxy, platform,
and optional website in that order. It waits for each stack to become healthy.

## Commands

Run these through `docker/stacks/bin/vendra` from the checkout.

| Command | Purpose |
| --- | --- |
| `vendra config` | validate required values, Compose files, runtime access, and network state |
| `vendra up` | validate config, ensure the network, start every stack |
| `vendra down` | stop every stack |
| `vendra restart` | down then up |
| `vendra ps` | stack services plus the storefront fleet |
| `vendra logs [target]` | follow logs — `proxy`, `website`, a platform service, or a container |
| `vendra artisan <args>` | run artisan inside the platform container |
| `vendra urls` | print the estate's URLs |
| `vendra hosts` | print an `/etc/hosts` block for a local estate |
| `vendra certs` | issue a local certificate with mkcert |

## Operations

- [Local source development, Docker or Podman, and storefronts](../../docs/estate-operations.md)
- [Certificates, local DNS, and exposed ports](../../docs/estate-operations.md#certificates)
- [Application environment example](../../.env.example) and [estate environment example](.env.example)
