# Use PHP 8.2 with Apache and Composer preinstalled
FROM php:8.2-apache

# Install system dependencies required by PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip zip libonig-dev libpng-dev libjpeg-dev libfreetype6-dev

# Enable PHP extensions required by Laravel
RUN docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .

# Install Composer
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader \
    && rm composer-setup.php

# Cache Laravel config/routes/views
RUN php artisan key:generate --force \
    && php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache

# Expose port 80 and start Laravel
EXPOSE 80
CMD php artisan serve --host=0.0.0.0 --port=80
