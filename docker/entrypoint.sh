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

# Cache Laravel config, routes, and views when APP_KEY is provided.
# Note: database migrations are intentionally NOT executed on container startup.
if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
