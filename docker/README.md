# Vendra Docker

The [Dockerfile](Dockerfile) builds the Vendra application image with
FrankenPHP, locked production Composer dependencies, and compiled frontend
assets. The [entrypoint](docker-entrypoint.sh) waits for the configured
database and Redis, runs migrations, and warms application caches.
The app serves HTTP on port 8080. The estate's Traefik proxy terminates TLS.

The [release image workflow](../.github/workflows/release-image.yml) publishes
stable version tags to `ghcr.io/misaf/vendra` for `linux/amd64` and
`linux/arm64`. It applies full-version and major/minor tags as well as
`latest` for stable releases.

For deployment, local source development, and runtime socket isolation, see
the [estate guide](stacks/README.md).
