# docssign-tester — Laravel 13 acceptance harness (PHP 8.4.27).
FROM php:8.4.27-cli@sha256:d63e8b80cd4c6cfd01cfa7c910522e299cdc7ca1a2b6d6563db48df3c17e6c55

RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev unzip \
 && docker-php-ext-install mbstring pdo_mysql \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

# .env is excluded from the build context; the runtime generates the app key.
RUN cp .env.example .env \
 && composer install --no-interaction --prefer-dist --optimize-autoloader

EXPOSE 8000

CMD ["sh", "-c", "php artisan key:generate --force && php artisan serve --host=0.0.0.0 --port=8000"]
