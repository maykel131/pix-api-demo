FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-scripts

FROM php:8.4-cli-alpine
WORKDIR /app
COPY --from=vendor --chown=www-data:www-data /app ./
RUN chown www-data:www-data /app /app/database
USER www-data
RUN cp .env.example .env && touch database/database.sqlite
EXPOSE 8000
CMD ["sh", "-c", "php artisan key:generate && php artisan migrate --force && exec php artisan serve --host=0.0.0.0 --no-reload"]
