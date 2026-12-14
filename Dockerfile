FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        unzip \
        libonig-dev \
        libicu-dev \
        libpq-dev \
        libpng-dev \
    && docker-php-ext-install pdo_pgsql pgsql intl mbstring gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-localhub.ini /usr/local/etc/php/conf.d/zz-localhub.ini
COPY docker/entrypoint-dev.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY . .

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]