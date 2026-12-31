FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN install-php-extensions pdo_pgsql curl fileinfo

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

RUN printf "upload_max_filesize=2M\npost_max_size=4M\n" \
    > "$PHP_INI_DIR/conf.d/uploads.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
COPY app ./app

RUN composer install --no-dev --no-interaction --optimize-autoloader

COPY config/database.php config/storage.php ./config/
COPY public/index.php ./public/
COPY public/css ./public/css
COPY public/js ./public/js

COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]