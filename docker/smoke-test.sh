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
"${compose[@]}" up --detach --wait --wait-timeout 360 php

machine="$("${compose[@]}" exec -T php uname -sm)"
case "$SMOKE_PLATFORM:$machine" in
    'linux/amd64:Linux x86_64'|'linux/arm64:Linux aarch64') ;;
    *)
        echo "Expected $SMOKE_PLATFORM, container reported $machine" >&2
        exit 1
        ;;
esac
printf 'Running %s (%s)\n' "$SMOKE_PLATFORM" "$machine"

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

# The browser docs need published Swagger UI assets in addition to the OpenAPI document.
swagger_asset='/vendor/api-platform/swagger-ui/swagger-ui-bundle.js'
swagger_html="$(curl --fail --silent --show-error --max-time 30 \
    --header "Host: api.$BASE_DOMAIN" \
    --header 'Accept: text/html' \
    "$endpoint/api/docs")"
if [[ "$swagger_html" != *"$swagger_asset"* ]]; then
    echo "Expected API docs HTML to reference $swagger_asset" >&2
    exit 1
fi
swagger_type="$(curl --fail --silent --show-error --max-time 20 \
    --header "Host: api.$BASE_DOMAIN" \
    --output /dev/null --write-out '%{content_type}' "$endpoint$swagger_asset")"
case "$swagger_type" in
    text/javascript*|application/javascript*) ;;
    *) echo "Unexpected content type for $swagger_asset: $swagger_type" >&2; exit 1 ;;
esac

# Fetch the hashed production entry points from the same web server as the app.
manifest="$("${compose[@]}" exec -T php cat /app/public/build/manifest.json)"
for entry in resources/css/app.css resources/js/app.js resources/css/filament/admin/theme.css; do
    asset="$(jq --exit-status --raw-output --arg entry "$entry" '.[$entry].file | strings' <<< "$manifest")"
    content_type="$(curl --fail --silent --show-error --max-time 20 \
        --output /dev/null --write-out '%{content_type}' "$endpoint/build/$asset")"
    case "$entry:$content_type" in
        *.css:text/css*|*.js:text/javascript*|*.js:application/javascript*) ;;
        *) echo "Unexpected content type for $asset: $content_type" >&2; exit 1 ;;
    esac
done
