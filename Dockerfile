# Use PHP 8.2 with Apache
FROM php:8.2-apache

# ------------------------------------------------------------
# 1. Install system dependencies, Node, and PHP extensions
# ------------------------------------------------------------
RUN apt-get update && apt-get install -y \
    git unzip zip curl gnupg \
    libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql mbstring exif pcntl bcmath gd \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# ------------------------------------------------------------
# 2. Set working directory
# ------------------------------------------------------------
WORKDIR /var/www/html

# ------------------------------------------------------------
# 3. Copy project files
# ------------------------------------------------------------
COPY . .

# ------------------------------------------------------------
# 4. Install Composer dependencies
# ------------------------------------------------------------
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader \
    && rm composer-setup.php

# ------------------------------------------------------------
# 5. Build frontend assets with Vite
# ------------------------------------------------------------
RUN npm ci \
    && npm run build \
    && rm -rf node_modules

# ------------------------------------------------------------
# 6. Ensure writable directories for Laravel
# ------------------------------------------------------------
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

# ------------------------------------------------------------
# 7. Enable Apache mod_rewrite for Laravel routes
# ------------------------------------------------------------
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# ------------------------------------------------------------
# 8. Point Apache to Laravel's public directory
# ------------------------------------------------------------
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/sites-available/default-ssl.conf

# ------------------------------------------------------------
# 9. Expose HTTP port
# ------------------------------------------------------------
EXPOSE 80

# ------------------------------------------------------------
# 10. Register entrypoint
# ------------------------------------------------------------
RUN cat <<'EOF' > /usr/local/bin/docker-entrypoint.sh
#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ -n "${PORT:-}" ]; then
    echo "Configuring Apache to listen on port ${PORT}..."
    sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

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
EOF
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]

# ------------------------------------------------------------
# 11. Start Apache (Laravel caches should be handled by deploy hooks)
# ------------------------------------------------------------
CMD ["apache2-foreground"]
