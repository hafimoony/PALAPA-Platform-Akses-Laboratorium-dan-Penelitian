#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env

until php -r "new PDO('pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');" 2>/dev/null; do
  echo "Menunggu PostgreSQL..."
  sleep 2
done

grep -q "^APP_KEY=base64" .env || php artisan key:generate --force

php artisan migrate --force

exec "$@"