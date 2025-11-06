# Use PHP 8.2 with Apache
FROM php:8.2-apache

# ------------------------------------------------------------
# 🧱 1. Install dependencies and PHP extensions for Laravel
# ------------------------------------------------------------
RUN apt-get update && apt-get install -y \
    git unzip zip libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd

# ------------------------------------------------------------
# ⚙️ 2. Set working directory
# ------------------------------------------------------------
WORKDIR /var/www/html

# ------------------------------------------------------------
# 📂 3. Copy project files into the container
# ------------------------------------------------------------
COPY . .

# ------------------------------------------------------------
# 📦 4. Install Composer and PHP dependencies
# ------------------------------------------------------------
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader \
    && rm composer-setup.php

# ------------------------------------------------------------
# 🌐 5. Enable Apache mod_rewrite for Laravel routes
# ------------------------------------------------------------
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# ------------------------------------------------------------
# 🧹 6. Clear and rebuild Laravel caches
# ------------------------------------------------------------
RUN php artisan config:clear \
    && php artisan cache:clear \
    && php artisan route:clear \
    && php artisan view:clear \
    && php artisan config:cache

# ------------------------------------------------------------
# 🚀 7. Expose HTTP port and start Laravel + auto-migrate
# ------------------------------------------------------------
EXPOSE 80

CMD php artisan migrate --force || true && php artisan serve --host=0.0.0.0 --port=80