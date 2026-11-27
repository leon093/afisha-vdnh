#!/bin/sh

set -e

DB_FILE="${DB_DATABASE:-/var/www/html/storage/app/database.sqlite}"

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
fi

mkdir -p \
    storage/app \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan package:discover --ansi

if [ ! -d public/vendor/orchid ]; then
    php artisan orchid:publish
fi

php artisan migrate --force

SEED_MARKER="${SEED_MARKER:-/var/www/html/storage/app/.seeded}"

if [ "${SEED_ON_START:-false}" = "true" ] && [ ! -f "$SEED_MARKER" ]; then
    php artisan db:seed --force
    touch "$SEED_MARKER"
fi

# Artisan runs as root; make sure the web process can write to the DB and caches.
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
