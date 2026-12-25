FROM alpine:3.22 AS base
RUN apk add --no-cache php84 php84-fpm php84-ctype php84-curl php84-dom \
    php84-fileinfo php84-mbstring php84-openssl php84-pdo php84-pdo_mysql \
    php84-phar php84-session php84-simplexml php84-tokenizer php84-xml \
    php84-xmlreader php84-xmlwriter php84-iconv \
    && ln -s /usr/bin/php84 /usr/local/bin/php \
    && addgroup -S app && adduser -S -G app app \
    && sed -i 's/^listen = .*/listen = 0.0.0.0:9000/; s/^;clear_env = no/clear_env = no/' /etc/php84/php-fpm.d/www.conf \
    && sed -i 's|^;error_log = log/php84/error.log|error_log = /proc/self/fd/2|' /etc/php84/php-fpm.conf
WORKDIR /var/www

FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/api-docs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && composer check-platform-reqs --no-dev \
    && php artisan l5-swagger:generate \
    && rm -rf /var/www/vendor/swagger-api/swagger-ui/src \
        /var/www/vendor/swagger-api/swagger-ui/.claude \
        /var/www/vendor/swagger-api/swagger-ui/config \
        /var/www/vendor/swagger-api/swagger-ui/dev-helpers \
        /var/www/vendor/swagger-api/swagger-ui/docker \
        /var/www/vendor/swagger-api/swagger-ui/flavors \
        /var/www/vendor/swagger-api/swagger-ui/release \
        /var/www/vendor/swagger-api/swagger-ui/swagger-ui-dist-package \
        /var/www/vendor/swagger-api/swagger-ui/webpack \
    && rm -f /var/www/vendor/swagger-api/swagger-ui/package-lock.json \
        /var/www/vendor/swagger-api/swagger-ui/dist/swagger-ui-es-bundle.js \
        /var/www/vendor/swagger-api/swagger-ui/dist/swagger-ui-es-bundle-core.js \
    && chown -R app:app storage bootstrap/cache

FROM base AS php
COPY --from=build /var/www /var/www
USER app
EXPOSE 9000
ENTRYPOINT ["sh", "-c", "php artisan migrate --force && exec php-fpm84 -F"]

FROM nginx:alpine AS nginx
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=php /var/www/public /var/www/public
EXPOSE 80
