FROM composer:2 AS composer

FROM dunglas/frankenphp:1-php8.3-bookworm

WORKDIR /app

RUN install-php-extensions pdo_mysql redis zip

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --no-interaction

COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 docker/app-entrypoint.sh /usr/local/bin/tourism-entrypoint

ENTRYPOINT ["/usr/local/bin/tourism-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
