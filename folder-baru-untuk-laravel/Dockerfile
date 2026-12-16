FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libpng-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring zip exif pcntl bcmath gd \
    && a2enmod rewrite

ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

RUN echo '<IfModule mpm_prefork_module>\n\
    StartServers 2\n\
    MinSpareServers 2\n\
    MaxSpareServers 4\n\
    MaxRequestWorkers 12\n\
    MaxConnectionsPerChild 100\n\
</IfModule>' > /etc/apache2/mods-available/mpm_prefork.conf

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

CMD php artisan config:cache && php artisan route:cache && apache2-foreground
CMD php artisan config:cache && php artisan route:cache && apache2-foreground
