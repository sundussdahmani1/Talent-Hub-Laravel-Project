# Image PHP-FPM pour TalentHub (application, worker de file d'attente et planificateur partagent la même image).
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --optimize-autoloader

FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json vite.config.ts tsconfig.json ./
RUN npm ci
COPY resources ./resources
COPY lang ./lang
COPY public ./public
RUN npm run build

FROM php:8.4-fpm-alpine
RUN apk add --no-cache libzip-dev icu-dev oniguruma-dev tesseract-ocr tesseract-ocr-data-fra tesseract-ocr-data-eng \
    && docker-php-ext-install pdo_mysql zip intl mbstring bcmath opcache pcntl
RUN sed -i 's/^pm.max_children = 5$/pm.max_children = 16/; s/^pm.start_servers = 2$/pm.start_servers = 8/; s/^pm.min_spare_servers = 1$/pm.min_spare_servers = 4/; s/^pm.max_spare_servers = 3$/pm.max_spare_servers = 12/' /usr/local/etc/php-fpm.d/www.conf
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=frontend /app/public/build ./public/build
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
ENV TALENTHUB_TESSERACT=/usr/bin/tesseract
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
