#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

echo "Optimizing Laravel caches..."
php artisan optimize --no-ansi

if [ ! -L public/storage ]; then
    echo "Creating storage symlink..."
    php artisan storage:link --no-ansi || true
fi

attempt=0
max_attempts=5
until php artisan migrate --force --no-ansi; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Migration failed after ${attempt} attempts; exiting."
        exit 1
    fi
    echo "Migration attempt ${attempt} failed; retrying in 5 seconds..."
    sleep 5
done

exec "$@"
