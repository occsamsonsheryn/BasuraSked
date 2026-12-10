FROM php:8.3-apache

# MySQL driver + production PHP settings (no warnings leaking into JSON)
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Render tells the container which port to use through $PORT
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf

# Let api/.htaccess work
RUN printf '<Directory /var/www/html/api>\n    AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/api.conf \
    && a2enconf api

# Your PHP API ends up at /var/www/html/api
COPY api/ /var/www/html/api/
# _db.php looks for ../../config.php, which is /var/www/config.php here
COPY docker/config.php /var/www/config.php
RUN rm -f /var/www/html/api/config.local.php

EXPOSE 10000
