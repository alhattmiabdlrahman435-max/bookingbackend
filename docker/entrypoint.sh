#!/bin/sh
set -e

cd /var/www/html

# Ensure writable directories exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public
chown -R www-data:www-data storage bootstrap/cache

# Ensure public/storage symlink exists
if [ ! -L public/storage ]; then
  php artisan storage:link --no-interaction || true
fi

# Cache configuration & routes at container startup using runtime environment variables
php artisan config:clear --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Run migrations automatically if enabled
if [ "${MIGRATE_ON_BOOT:-false}" = "true" ]; then
  php artisan migrate --force --no-interaction
fi

# Seed initial categories, cities, amenities & admin user when enabled (idempotent)
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
  php artisan db:seed --class=NazeelSeeder --force --no-interaction
fi

exec "$@"
