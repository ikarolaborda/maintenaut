#!/bin/sh
set -e

# Run as the entrypoint for the PHP-FPM container.
# Handles one-time setup: migrations, caching, storage linking.

echo "[entrypoint] Starting initialization..."

# Wait for database to be ready (simple retry loop)
MAX_RETRIES=30
RETRY=0
until php artisan db:monitor --databases=pgsql > /dev/null 2>&1 || [ $RETRY -ge $MAX_RETRIES ]; do
    RETRY=$((RETRY + 1))
    echo "[entrypoint] Waiting for database... (attempt $RETRY/$MAX_RETRIES)"
    sleep 2
done

if [ $RETRY -ge $MAX_RETRIES ]; then
    echo "[entrypoint] WARNING: Database may not be ready, proceeding anyway..."
fi

# Run migrations
php artisan migrate --force --no-interaction

# Cache configuration for performance
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Storage link
php artisan storage:link --force 2>/dev/null || true

echo "[entrypoint] Initialization complete."

# Execute the CMD
exec "$@"
