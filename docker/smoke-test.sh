#!/usr/bin/env bash
set -euo pipefail

export VENDRA_PLATFORM_IMAGE="${1:?expected a production image reference}"
export SMOKE_PLATFORM="${2:?expected linux/amd64 or linux/arm64}"
export BASE_DOMAIN=vendra.test
export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=
export DB_PASSWORD=smoke
export DB_ROOT_PASSWORD=smoke

docker_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
compose=(
    docker compose --project-name "vendra-smoke-$$"
    --file "$docker_dir/stacks/platform/docker-compose.yml"
    --file "$docker_dir/stacks/platform/docker-compose.smoke.yml"
)

cleanup() {
    local status=$?
    if (( status != 0 )); then
        "${compose[@]}" ps --all
        "${compose[@]}" logs --no-color mysql redis php
    fi
    "${compose[@]}" down --volumes
}
trap cleanup EXIT

# php depends on healthy MySQL and Redis. Its image healthcheck probes /up
# after the production entrypoint has run migrations and warmed caches.
"${compose[@]}" up --wait --wait-timeout 360 php

container_id="$("${compose[@]}" ps --quiet php)"
image_id="$(docker inspect --format '{{.Image}}' "$container_id")"
actual_platform="$(docker image inspect --format '{{.Os}}/{{.Architecture}}' "$image_id")"
if [[ "$actual_platform" != "$SMOKE_PLATFORM" ]]; then
    echo "Expected $SMOKE_PLATFORM, started $actual_platform" >&2
    exit 1
fi

migrations="$("${compose[@]}" exec -T php php artisan migrate:status --database=mysql --no-ansi --no-interaction)"
printf '%s\n' "$migrations"
if ! grep -Eq ' Ran[[:space:]]*$' <<< "$migrations" || grep -Eq ' Pending[[:space:]]*$' <<< "$migrations"; then
    echo "Expected applied MySQL migrations with none pending" >&2
    exit 1
fi

endpoint="http://$("${compose[@]}" port php 8080)"
curl --fail --silent --show-error --max-time 20 "$endpoint/up" > /dev/null
curl --fail --silent --show-error --max-time 30 \
    --header "Host: api.$BASE_DOMAIN" \
    --header 'Accept: application/vnd.openapi+json' \
    "$endpoint/api/docs" |
    jq --exit-status '.openapi and .paths["/api/catalog/products"].get' > /dev/null
