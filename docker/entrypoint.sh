#!/bin/sh
set -e

cd /app

# Ensure required writable directories exist on ephemeral container startup
mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/public \
    bootstrap/cache

# Ensure public/storage symlink exists
if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Cache Laravel config at runtime (env vars arrive on startup), while routes
# and views are pre-compiled during Docker build with safe runtime fallbacks.
# Note: database migrations are intentionally NOT executed on container startup.
if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction

    if [ ! -f bootstrap/cache/routes-v7.php ]; then
        php artisan route:cache --no-interaction
    fi

    if [ -z "$(ls -A storage/framework/views 2>/dev/null)" ]; then
        php artisan view:cache --no-interaction
    fi
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
