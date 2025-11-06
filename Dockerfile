# Use PHP 8.2 with Apache
FROM php:8.2-apache

# ------------------------------------------------------------
# 1. Install dependencies and PHP extensions for Laravel
# ------------------------------------------------------------
RUN apt-get update && apt-get install -y \
    git unzip zip libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd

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
# 5. Enable Apache mod_rewrite for Laravel routes
# ------------------------------------------------------------
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# ------------------------------------------------------------
# 6. Expose HTTP port
# ------------------------------------------------------------
EXPOSE 80

# ------------------------------------------------------------
# 7. Start command (run-time cache rebuild + migrate)
# ------------------------------------------------------------
CMD php artisan config:clear \
    && php artisan cache:clear \
    && php artisan route:clear \
    && php artisan view:clear \
    && php artisan config:cache \
    && php artisan migrate --force || true \
    && php artisan serve --host=0.0.0.0 --port=80
