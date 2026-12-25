FROM php:8.4-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html/

# Only what the application needs at run time. Tests, dumps and the
# repository itself stay out of the web root.
COPY composer.json composer.lock .htaccess index.php ./
COPY inc/ inc/
COPY Controller/ Controller/
COPY Model/ Model/

RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader
