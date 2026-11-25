FROM node:22.23.4-bookworm-slim AS frontend
WORKDIR /workspace
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM php:8.3-apache-bookworm AS app

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_NAME="Film Studio Admin" \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    PORT=3000 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev libonig-dev libxml2-dev libzip-dev ca-certificates unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring xml dom intl zip bcmath \
    && a2enmod rewrite headers \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && printf '\n<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /workspace/public/build /var/www/html/public/build

RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache \
    && cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini \
    && printf '\nopcache.enable=1\nopcache.validate_timestamps=0\n' >> /usr/local/etc/php/conf.d/99-production.ini

COPY docker/entrypoint.sh /usr/local/bin/web-entrypoint
RUN chmod 0755 /usr/local/bin/web-entrypoint

EXPOSE 3000
ENTRYPOINT ["/usr/local/bin/web-entrypoint"]
