# Archive API image: PHP 8.3 with the PostgreSQL extension.
FROM php:8.3-cli-alpine
RUN apk add --no-cache libpq-dev \
    && docker-php-ext-install pdo_pgsql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
# If vendor/ already exists (local copy) composer only verifies it; on a clean clone it downloads it.
RUN composer install --no-interaction --no-scripts --prefer-dist \
    && composer dump-autoload --optimize \
    && chmod +x docker/entrypoint.sh
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 8000
ENTRYPOINT ["docker/entrypoint.sh"]
