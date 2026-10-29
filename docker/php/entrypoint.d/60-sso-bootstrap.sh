#!/bin/sh
# Prepares the SSO server on container start (runs after serversideup's Laravel automations).
set -e

if [ "${SSO_BOOTSTRAP:-false}" != "true" ]; then
    exit 0
fi

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
    echo "🧩 [sso] Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist
fi

if [ -z "${PASSPORT_PRIVATE_KEY:-}" ] && [ ! -f storage/oauth-private.key ]; then
    echo "🔑 [sso] Generating OAuth signing keys..."
    php artisan passport:keys --no-interaction
fi

if [ "${SSO_SEED:-false}" = "true" ]; then
    echo "🌱 [sso] Seeding default roles, users and the demo client..."
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
fi
