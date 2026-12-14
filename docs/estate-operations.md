# Estate operations

Follow the [estate quick start](../docker/stacks/README.md#quick-start) to
prepare the environment and bring up the stack. The examples below use
`vendra` for the [host CLI](../docker/stacks/bin/vendra).

## Local source development

Use development mode when the platform should run from the current checkout
instead of rebuilding an image after every source change:

```sh
docker/stacks/bin/vendra dev config
docker/stacks/bin/vendra dev up
```

The local override builds the lightweight `development` Docker target as
`vendra-platform:dev`. That target supplies only PHP, extensions, FrankenPHP,
and system configuration; it does not copy, install, or build the application.
The complete repository, including the host's `vendor/`, is bind-mounted at
`/app`, so run `composer install` on the host before starting it. Only
container-generated `bootstrap/cache/` remains in a named volume. The override
sets `APP_ENV=local`, `APP_DEBUG=true`, and `LOG_LEVEL=debug`. Production cache
warming is disabled and Laravel's caches are cleared when the web containers
start. Development mode skips the explicit image-pull phase and reuses the local
runtime image after its first build; application source changes never rebuild it.

Normal PHP, Blade, configuration, route, and package source edits are visible
without rebuilding the image. Restart the long-running processes after changing
code they have already loaded:

```sh
docker/stacks/bin/vendra dev restart-workers
```

Install the frontend dependencies on the host before serving the admin panel.
Run Vite in development mode so it writes its hot file into the mounted
checkout:

```sh
npm ci --ignore-scripts
npm run dev
```

For a local stack without the Vite development server, run `npm run build`
on the host before opening the admin panel.

Use `vendra dev restart` when startup configuration or the container environment
changes. After changing Composer dependencies, run `composer install` or
`composer update` on the host; the containers see the resulting `vendor/` changes
through the same bind mount without rebuilding the platform image.

## Docker or Podman

Both serve the Engine API these stacks and the platform speak, so either runs the
estate. Name the runtime in the root `.env` and its host socket in
`docker/stacks/.env`:

```sh
# .env
CONTAINER_RUNTIME=podman
STOREFRONT_LOG_DRIVER=k8s-file

# docker/stacks/.env
CONTAINER_SOCKET=/run/user/1000/podman/podman.sock   # rootless
```

`bin/vendra` drives `$CONTAINER_RUNTIME compose|network|ps|inspect|logs`, and the
socket is mounted into `storefront-worker` at the Docker path either way, so the
container's `DOCKER_HOST` and `PODMAN_HOST` are both
`unix:///var/run/docker.sock`. Compose maps `CONTAINER_RUNTIME` to the platform's
`CONTAINER_DRIVER`, which selects the matching Laravel Docker Engine driver.

A rootless Podman socket grants control of the owning user’s containers.
Before switching, check socket activation, logging, health checks, and boot
behavior.

- Enable the socket: `systemctl --user enable --now podman.socket`, plus
  `loginctl enable-linger <user>` so it survives logout.
- **Logging.** `json-file` and its `max-size`/`max-file` options are Docker's.
  Podman logs through `k8s-file` or journald and rejects options for a driver it
  is not using. Set `STOREFRONT_LOG_DRIVER` accordingly, or empty to inherit.
- **Health checks.** Podman runs a container's `HEALTHCHECK` through transient
  systemd timers. Without systemd the health state never populates, the
  provisioner's gate degrades to "started rather than healthy", and it logs a
  warning each time it does. Deployments still land; you just stop learning that
  a storefront booted broken.
- **Restart on boot.** `unless-stopped` is honored while Podman is running, but
  surviving a reboot needs `podman-restart.service` enabled. Docker's daemon does
  this for free.

## MySQL 8.4 to 9.7 LTS

Before upgrading an existing estate, use the [MySQL Shell upgrade checker](https://dev.mysql.com/doc/mysql-shell/en/mysql-shell-utilities-upgrade.html)
against the source server. Restore a backup into an isolated MySQL 8.4
instance first. Run the new application's migrations while that instance is
still on 8.4. The Pulse migration rebuilds three tables to replace MD5-generated
keys with SHA-256 and requires time and space for table copies.

Take a new logical backup from the prepared 8.4 instance and restore it into
fresh 9.7 storage. Verify application migrations, tenant isolation, Pulse and
checkout. Also rehearse restoring the backup into fresh 8.4 storage so recovery
is tested ahead of the cutover.

At cutover, pause application writes and workers and back up 8.4. Apply the
Pulse migration on 8.4, take a final logical backup, and restore it into fresh
9.7 storage under the estate's MySQL service. Keep the original 8.4 backups and
record the image version. Run the application checks before resuming traffic
and workers.

For rollback, pause writes and workers again. Restore the verified pre-upgrade
backup into fresh storage using the recorded 8.4 image. Verify the restored
database and reconcile any writes made after the backup before resuming
traffic. Keep the 9.7 data separate from the 8.4 instance.

## Storefront workers and recovery

The platform creates, replaces, and health-gates storefront containers itself
through the Engine API — see `Misaf\VendraStore\Services\ContainerStorefrontProvisioner`.
There is no compose project per store. A storefront is one container carrying
the `traefik.*` labels Traefik discovers and `io.vendra.*` labels marking it as
platform-owned, so the platform never touches a container it did not place.

`ProvisionStorefrontJob` runs on its own `storefronts` queue, served by the
`storefront-worker` container. That is the only container in the estate holding a
runtime socket, which is root-equivalent on the host under Docker (with rootless Podman limited to the owning user’s privileges). Horizon's supervisor
deliberately does not list that queue. Keep the socket and the `storefronts` queue isolated to this worker.

Useful commands, all through `vendra artisan`:

```sh
vendra artisan vendra-store:status          # the fleet as the database sees it
vendra artisan vendra-store:reconcile       # correct whatever has drifted
vendra artisan vendra-store:retry-failed    # re-provision only the failures
vendra artisan vendra-store:redeploy        # rebuild everything (an outage)
```

`reconcile` compares each storefront against what the database intends and
applies the narrowest correction — starting a stopped container, stopping one
that should be down, rebuilding only what is missing, unhealthy, or serving the
wrong image. A converged estate comes through untouched. Add `--sync` to run it in the foreground and see a per-outcome tally.

`redeploy` is the blunt instrument: it removes and recreates every storefront
meant to be running, each one down for its own pull and health check, one after
another. Reach for it when the change is one convergence cannot see — an image
republished under the same reference, say — and expect an outage.

## Certificates

Traefik owns TLS. Nothing in this repository generates a CA.

**Production** — set `CERT_RESOLVER=letsencrypt` and `ACME_EMAIL`. Traefik obtains
and renews every certificate over the HTTP challenge, storefront domains
included. Ports 80 and 443 must be reachable from the internet, and a customer
domain must resolve here before its certificate can be issued.

One exception: the per-tenant panels at `<slug>.admin.<base>` are matched by a
pattern, not a host, so the HTTP challenge has no single domain to prove. Serving
them over ACME needs a wildcard certificate for `*.admin.<base>`, which requires
the DNS challenge and a provider credential — add a `dnsChallenge` resolver and
`tls.domains` to the `tenant-panels` router in [the Traefik routing configuration](../docker/stacks/proxy/dynamic/vendra.yml). Without
that they fall back to the default certificate.

**Local** — leave `CERT_RESOLVER` empty and run `vendra certs`, which issues a
certificate with mkcert into `<state>/certificates`. Traefik serves it as the
default certificate. Re-run it after adding a store so the new domain is
covered, then `vendra restart`.

Storefronts also make server-side calls to the API. For mkcert, copy the public
`rootCA.pem` from `mkcert -CAROOT` to a directory on the container runtime
host. Set `STOREFRONT_CERTIFICATES_PATH` to that directory and
`STOREFRONT_CA_FILE=rootCA.pem` in the platform stack environment. The
provisioner mounts that file read-only and adds it to Node's trusted roots.
Keep CA and server private keys on the host. Redeploy existing storefronts to
apply the settings.

HSTS is off unless `CERT_RESOLVER` is set. Sending it with a certificate the
browser does not trust pins the host to HTTPS *and* removes the "proceed anyway"
bypass, leaving a local `.test` host unreachable until HSTS state is cleared by
hand.

## Local estates

`.test` does not resolve publicly:

```sh
vendra hosts | sudo tee -a /etc/hosts
```

Traefik carries network aliases for `BASE_DOMAIN` and `api.BASE_DOMAIN` on
`traefik-public`. Without them, containers would follow the host's
`/etc/hosts` entries to `127.0.0.1` — which inside a container is the container
itself, so a storefront's server-side call to the API fails with `ECONNREFUSED`
before it leaves the process.

## Exposure

Only ports 80 and 443 are public. MySQL and the Traefik dashboard bind to
loopback, reachable from the host or over `ssh -N -L …`. The dashboard is
unauthenticated — do not widen its address, and do not add a public router for
`api@internal`.
