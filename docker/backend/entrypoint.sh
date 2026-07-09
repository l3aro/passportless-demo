#!/bin/sh
set -e

cd /var/www/html

if [ ! -f composer.json ]; then
  echo "No Laravel app found in /var/www/html"
  exit 1
fi

if [ ! -d vendor ]; then
  echo "Installing PHP dependencies..."
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

mkdir -p database
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
fi

grep -q '^DB_CONNECTION=' .env && sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env || echo 'DB_CONNECTION=sqlite' >> .env
sed -i 's/^DB_HOST=.*/# DB_HOST=/' .env || true
sed -i 's/^DB_PORT=.*/# DB_PORT=/' .env || true
sed -i 's|^DB_DATABASE=.*|DB_DATABASE=/var/www/html/database/database.sqlite|' .env || true
grep -q '^DB_DATABASE=' .env || echo 'DB_DATABASE=/var/www/html/database/database.sqlite' >> .env

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force --no-interaction
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

php artisan migrate --force --no-interaction 2>/dev/null || true

exec "$@"
