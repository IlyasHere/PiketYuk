#!/bin/sh
set -eu

# Laravel hanya menulis ke /tmp; data pengguna dan sesi tetap di PostgreSQL.
mkdir -p "$LARAVEL_STORAGE_PATH/app/seeds" \
    "$LARAVEL_STORAGE_PATH/app/private" \
    "$LARAVEL_STORAGE_PATH/framework/cache/data" \
    "$LARAVEL_STORAGE_PATH/framework/sessions" \
    "$LARAVEL_STORAGE_PATH/framework/views" \
    "$LARAVEL_STORAGE_PATH/logs"
cp /app/backend/storage/app/seeds/*.json "$LARAVEL_STORAGE_PATH/app/seeds/"

exec frankenphp run --config /etc/caddy/Caddyfile
