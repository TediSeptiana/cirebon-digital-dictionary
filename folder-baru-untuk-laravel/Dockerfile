FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring zip exif pcntl bcmath gd intl \
    && a2enmod rewrite
# Hindari peringatan Composer saat dijalankan sebagai root di dalam Docker
ENV COMPOSER_ALLOW_SUPERUSER=1

# 1. Aktifkan mod_rewrite Apache untuk Laravel
RUN a2enmod rewrite

# 2. Instal paket sistem minimal & gunakan installer ekstensi yang cepat/hemat RAM
COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions \
    pdo_pgsql \
    pgsql \
    zip \
    exif \
    pcntl \
    bcmath \
    gd \
    intl \
    opcache

# 3. Atur DocumentRoot Apache ke folder /public milik Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 4. Konfigurasi mpm_prefork hemat RAM (dipertahankan dari config awalmu)
RUN printf '<IfModule mpm_prefork_module>\n\
    StartServers 2\n\
    MinSpareServers 2\n\
    MaxSpareServers 4\n\
    MaxRequestWorkers 12\n\
    MaxConnectionsPerChild 100\n\
</IfModule>\n' > /etc/apache2/mods-available/mpm_prefork.conf

# 5. Instal Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 6. Salin composer.json & lock lebih dulu agar layer cache lebih efisien
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# 7. Salin seluruh source code aplikasi
COPY . .

# 8. Generate autoloader & atur permission storage/bootstrap cache
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 9. Jalankan cache config/route saat startup lalu nyalakan Apache
CMD ["sh", "-c", "php artisan config:cache && php artisan route:cache && apache2-foreground"]