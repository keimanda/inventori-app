FROM serversideup/php:8.3-fpm-nginx

USER root
RUN install-php-extensions pdo_mysql gd bcmath intl zip
USER www-data

ENV PHP_OPCACHE_ENABLE=1

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist

COPY --chown=www-data:www-data . .

RUN composer dump-autoload --optimize --no-dev

EXPOSE 8080