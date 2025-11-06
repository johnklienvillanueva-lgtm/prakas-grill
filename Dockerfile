# Use PHP 8.2 with Apache
FROM php:8.2-apache

# ------------------------------------------------------------
# 1. Install dependencies and PHP extensions for Laravel
# ------------------------------------------------------------
RUN apt-get update && apt-get install -y \
    git unzip zip libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql mbstring exif pcntl bcmath gd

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
# 5. Ensure writable directories for Laravel
# ------------------------------------------------------------
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

# ------------------------------------------------------------
# 6. Enable Apache mod_rewrite for Laravel routes
# ------------------------------------------------------------
RUN a2enmod rewrite
COPY ./public/.htaccess /var/www/html/public/.htaccess

# ------------------------------------------------------------
# 7. Point Apache to Laravel's public directory
# ------------------------------------------------------------
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/sites-available/default-ssl.conf

# ------------------------------------------------------------
# 8. Expose HTTP port
# ------------------------------------------------------------
EXPOSE 80

# ------------------------------------------------------------
# 9. Start Apache (Laravel caches should be handled by deploy hooks)
# ------------------------------------------------------------
CMD ["apache2-foreground"]
