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

php -r '
    $required = ["APP_KEY", "APP_ENV", "APP_DEBUG", "APP_URL", "DB_CONNECTION", "DB_URL", "PIKET_STORAGE_DRIVER", "SESSION_DRIVER", "SESSION_SECURE_COOKIE", "CACHE_STORE", "LOG_CHANNEL"];
    $missing = array_filter($required, fn ($name) => getenv($name) === false || getenv($name) === "");
    if ($missing) {
        fwrite(STDERR, "[PiketYuk] Variabel belum tersedia: ".implode(", ", $missing)."\n");
    }
    if (!extension_loaded("pdo_pgsql")) {
        fwrite(STDERR, "[PiketYuk] Extension pdo_pgsql belum aktif.\n");
    }
    if (!is_writable(getenv("LARAVEL_STORAGE_PATH"))) {
        fwrite(STDERR, "[PiketYuk] Direktori runtime Laravel tidak dapat ditulis.\n");
    }
'

exec frankenphp run --config /etc/caddy/Caddyfile
