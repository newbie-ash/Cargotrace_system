#!/bin/sh
set -e

# Substitute dynamic PORT from Render (defaults to 80 if not set)
PORT=${PORT:-80}
echo "[CargoTrace] Configuring Nginx to listen on port ${PORT}..."
sed -i "s/listen 80;/listen ${PORT};/g" /etc/nginx/nginx.conf

# Ensure storage directories exist with correct permissions
mkdir -p /var/www/html/storage/framework/cache/data
mkdir -p /var/www/html/storage/framework/sessions
mkdir -p /var/www/html/storage/framework/views
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Encryption keys must survive deploys so sessions and encrypted data remain readable.
if [ -z "${APP_KEY:-}" ]; then
    echo "[CargoTrace] APP_KEY is required. Set a persistent secret before starting." >&2
    exit 1
fi

php -r '$key = getenv("APP_KEY"); if (str_starts_with($key, "base64:")) { $key = base64_decode(substr($key, 7), true); } if (!is_string($key) || strlen($key) !== 32) { fwrite(STDERR, "[CargoTrace] APP_KEY must be a valid 32-byte key (php artisan key:generate --show).\n"); exit(1); }'

# Run database migrations if AUTO_MIGRATE is set to true
if [ "$AUTO_MIGRATE" = "true" ]; then
    echo "[CargoTrace] Running database migrations..."
    php artisan migrate --force
fi

if [ "${BOOTSTRAP_ADMIN:-false}" = "true" ]; then
    echo "[CargoTrace] Creating the initial administrator if needed..."
    php artisan cargotrace:bootstrap-admin --from-env
fi
unset BOOTSTRAP_ADMIN BOOTSTRAP_ADMIN_NAME BOOTSTRAP_ADMIN_EMAIL BOOTSTRAP_ADMIN_PASSWORD

echo "[CargoTrace] Optimizing Laravel cache for production..."
php artisan optimize

echo "[CargoTrace] Starting PHP-FPM..."
php-fpm -D

echo "[CargoTrace] Starting Nginx on port ${PORT}..."
exec nginx -g "daemon off;"
