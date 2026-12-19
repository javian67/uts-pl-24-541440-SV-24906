FROM php:8.4-fpm-alpine

# Install dependensi sistem minimal (varian Alpine) dan ekstensi PHP
RUN apk add --no-cache \
    curl \
    libpng-dev \
    oniguruma-dev \
    libxml2-dev \
    unzip \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd \
    && rm -rf /var/cache/apk/*

# Copy Composer dengan versi terkunci
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Optimasi Layer Cache: Copy file composer terlebih dahulu dengan kepemilikan non-root
COPY --chown=www-data:www-data composer.json composer.lock ./

# Install dependensi PHP produksi (tanpa dev packages)
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy seluruh source code backend dengan kepemilikan non-root
COPY --chown=www-data:www-data . .

# Generate autoloader composer & pastikan hak akses storage/cache untuk www-data
RUN composer dump-autoload --optimize \
    && chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# Jalankan container sebagai user non-root (www-data)
USER www-data

EXPOSE 8000 9000

CMD ["sh", "-c", "php-fpm -D && php artisan serve --host=0.0.0.0 --port=8000"]
