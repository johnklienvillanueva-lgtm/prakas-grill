# Use PHP 8.2 with Apache
FROM php:8.2-apache

# Install system dependencies required by Laravel & PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip zip libonig-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd

# Set working directory inside container
WORKDIR /var/www/html

# Copy all project files into container
COPY . .

# Install Composer globally
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader \
    && rm composer-setup.php

# (Optional) Apache mod_rewrite for Laravel pretty URLs
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# Expose HTTP port
EXPOSE 80

# Start command:
# 1️⃣ Attempt migrations (won’t break if already migrated)
# 2️⃣ Start Laravel server on port 80
CMD php artisan migrate --force || true && php artisan serve --host=0.0.0.0 --port=80
