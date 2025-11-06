# Use PHP 8.2 with Apache preinstalled
FROM php:8.2-apache

# Install system packages and required PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip zip libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd

# Set working directory inside the container
WORKDIR /var/www/html

# Copy all project files into the container
COPY . .

# Install Composer globally and dependencies
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader \
    && rm composer-setup.php

# Enable Apache mod_rewrite for Laravel
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# Clear and rebuild Laravel caches (to refresh env + config)
RUN php artisan config:clear \
    && php artisan cache:clear \
    && php artisan route:clear \
    && php artisan view:clear \
    && php artisan config:cache

# Expose the HTTP port
EXPOSE 80

# Start Laravel app and automatically run migrations (safe: won't crash if already migrated)
CMD php artisan migrate --force || true && php artisan serve --host=0.0.0.0 --port=80