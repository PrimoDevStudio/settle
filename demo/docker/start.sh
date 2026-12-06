#!/bin/sh
# Container entrypoint. The demo always starts from fresh seed data.
set -e

mkdir -p "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

php artisan migrate:fresh --seed --force
php artisan optimize

# Runs demo:reset at 03:00 every night.
php artisan schedule:work >/dev/null 2>&1 &

exec frankenphp php-server --listen ":${PORT:-8080}" --root public/
