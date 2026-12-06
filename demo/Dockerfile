# Build from the repository root so the demo can install Settle from ../:
#   docker build -f demo/Dockerfile .
FROM dunglas/frankenphp:1-php8.4-alpine
RUN install-php-extensions pdo_sqlite intl zip opcache pcntl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json ./
COPY config ./config
COPY database ./database
COPY resources ./resources
COPY routes ./routes
COPY src ./src
COPY demo ./demo

WORKDIR /app/demo
RUN composer install --no-dev --optimize-autoloader --prefer-dist --no-interaction \
    && rm -f .env

ENV APP_NAME=Plotline \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/settle-demo.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    SETTLE_FAKE=true \
    SETTLE_CURRENCY=ZAR \
    SETTLE_PORTAL_LAYOUT=layouts.app \
    XDG_DATA_HOME=/tmp/caddy \
    XDG_CONFIG_HOME=/tmp/caddy

EXPOSE 8080
CMD ["/app/demo/docker/start.sh"]
