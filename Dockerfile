FROM php:8.3-apache-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl unzip util-linux libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip bcmath \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

FROM php-base AS production
WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
COPY --from=dependencies /app/vendor ./vendor
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-production.ini /usr/local/etc/php/conf.d/zz-jauservice.ini
COPY docker/entrypoint.sh /usr/local/bin/jauservice-entrypoint

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr AUDIT_LOG_CHANNELS=audit_stderr \
    SESSION_DRIVER=database SESSION_SECURE_COOKIE=true SESSION_ENCRYPT=true \
    CACHE_STORE=database QUEUE_CONNECTION=sync FILESYSTEM_DISK=local

RUN mkdir -p storage/app/private/family storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --no-scripts --optimize \
    && composer check-platform-reqs --no-dev \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x /usr/local/bin/jauservice-entrypoint

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=180s --retries=3 CMD curl --fail --silent http://127.0.0.1/up || exit 1
ENTRYPOINT ["/usr/local/bin/jauservice-entrypoint"]
CMD ["apache2-foreground"]
