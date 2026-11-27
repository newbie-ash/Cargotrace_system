#!/bin/sh
set -e

# Substitute dynamic PORT from Render (defaults to 80 if not set)
PORT=${PORT:-80}
echo "[CargoTrace] Configuring Nginx to listen on port ${PORT}..."
sed -i "s/listen 80;/listen ${PORT};/g" /etc/nginx/conf.d/default.conf

# Ensure storage directories exist with correct permissions
mkdir -p /var/www/html/storage/framework/cache/data
mkdir -p /var/www/html/storage/framework/sessions
mkdir -p /var/www/html/storage/framework/views
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Generate app key if missing
if [ -z "$APP_KEY" ]; then
    echo "[CargoTrace] Warning: APP_KEY is not set. Generating temporary key..."
    php artisan key:generate --force
fi

# Cache configuration, routes, and views for production performance
echo "[CargoTrace] Caching configuration, routes, and views..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Run database migrations if AUTO_MIGRATE is set to true
if [ "$AUTO_MIGRATE" = "true" ]; then
    echo "[CargoTrace] Running database migrations..."
    php artisan migrate --force || true
fi

echo "[CargoTrace] Starting PHP-FPM..."
php-fpm -D

echo "[CargoTrace] Starting Nginx on port ${PORT}..."
exec nginx -g "daemon off;"
