# The site https://statamic.birchseek.com: Statamic with this add-on, and nothing else.
FROM composer:2 AS build
WORKDIR /app
RUN composer create-project statamic/statamic . "^6.0" --no-interaction --no-scripts --ignore-platform-reqs --prefer-dist \
  && composer require "birchseek/statamic-birchseek:^1.0.1" --no-interaction --no-scripts --ignore-platform-reqs \
  && composer install --no-dev --no-interaction --no-scripts --ignore-platform-reqs --optimize-autoloader \
  && rm -rf content resources/blueprints resources/views .env database/*.sqlite
COPY site/ ./
# Traefik ends https. Without this, Statamic makes http addresses.
RUN sed -i 's|^        //$|        $middleware->trustProxies(at: "*");|' bootstrap/app.php && grep -q trustProxies bootstrap/app.php

FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions bcmath exif gd intl zip opcache
WORKDIR /app
COPY --from=build /app ./
COPY start.sh /usr/local/bin/start-site
ENV SERVER_NAME=":8080" APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr \
  SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync STATAMIC_PRO_ENABLED=false
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
  && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan statamic:install --no-interaction
VOLUME /data
EXPOSE 8080
CMD ["start-site"]
