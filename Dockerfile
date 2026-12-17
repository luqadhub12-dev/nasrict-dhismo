FROM php:8.4.28-cli

RUN apt-get update && apt-get install -y git unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql bcmath pcntl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .

# Create writable Laravel directories BEFORE Composer runs artisan package:discover.
RUN mkdir -p bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/private \
    storage/app/public \
    && chmod -R 775 bootstrap/cache storage

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=file \
    CACHE_STORE=file

RUN chmod +x /app/start.sh
EXPOSE 10000
CMD ["/app/start.sh"]
