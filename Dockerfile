FROM mlocati/php-extension-installer:2 AS php-ext

# Stage 1: Build frontend assets (Node/npm stays out of the final runtime image)
FROM node:22-slim AS node-build
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: Production PHP 8.4 + Nginx runtime
FROM php:8.4-fpm

COPY --from=php-ext /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath intl opcache pcntl pdo_mysql zip gd @composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx unzip \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

RUN cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini

RUN printf '%s\n' \
    'expose_php = Off' \
    'memory_limit = 128M' \
    'upload_max_filesize = 12M' \
    'post_max_size = 12M' \
    'session.upload_progress.enabled = 0' \
    'opcache.enable = 1' \
    > /usr/local/etc/php/conf.d/zz-app.ini

RUN printf '%s\n' \
    '[www]' \
    'clear_env = no' \
    'pm = ondemand' \
    'pm.max_children = 4' \
    'pm.process_idle_timeout = 10s' \
    'pm.max_requests = 200' \
    'decorate_workers_output = no' \
    > /usr/local/etc/php-fpm.d/zz-app.conf

RUN printf '%s\n' \
    'server {' \
    '    listen __PORT__;' \
    '    listen [::]:__PORT__;' \
    '    root /app/public;' \
    '    index index.php index.html;' \
    '    charset utf-8;' \
    '    client_max_body_size 12m;' \
    '    server_tokens off;' \
    '    access_log /dev/stdout;' \
    '    error_log /dev/stderr;' \
    '    location / { try_files $uri $uri/ /index.php?$query_string; }' \
    '    location = /favicon.ico { access_log off; log_not_found off; }' \
    '    location = /robots.txt { access_log off; log_not_found off; }' \
    '    location ~ \.php$ {' \
    '        try_files $uri =404;' \
    '        fastcgi_pass 127.0.0.1:9000;' \
    '        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;' \
    '        include fastcgi_params;' \
    '        fastcgi_buffer_size 64k;' \
    '        fastcgi_buffers 16 32k;' \
    '        fastcgi_busy_buffers_size 128k;' \
    '    }' \
    '    location ~ /\.(?!well-known).* { deny all; }' \
    '}' \
    > /etc/nginx/conf.d/app.conf

RUN printf '%s\n' \
    '#!/bin/sh' \
    'set -e' \
    'cd /app' \
    'sed -i "s/__PORT__/${PORT:-3000}/g" /etc/nginx/conf.d/app.conf' \
    'php artisan storage:link >/dev/null 2>&1 || true' \
    'if [ "${RUN_MIGRATIONS_ON_BOOT:-true}" = "true" ]; then' \
    '    php artisan migrate --force >&2 || true' \
    'fi' \
    'php artisan config:cache || true' \
    'php artisan route:cache || true' \
    'php artisan view:cache || true' \
    'if [ "${RUN_BACKGROUND_WORKERS:-true}" = "true" ]; then' \
    '    (while true; do php /app/artisan queue:work --sleep=10 --tries=3 --max-time=1800 --memory=64 --queue=critical,default,notifications,notifications-low >&2 || true; sleep 5; done) &' \
    '    (while true; do sleep 60; php /app/artisan schedule:run --no-interaction >&2 || true; done) &' \
    'fi' \
    'php-fpm -D' \
    'exec nginx -g "daemon off;"' \
    > /usr/local/bin/ethiodeploy-start \
    && chmod +x /usr/local/bin/ethiodeploy-start

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction

COPY . .
COPY --from=node-build /build/public/build ./public/build

RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

CMD ["ethiodeploy-start"]
