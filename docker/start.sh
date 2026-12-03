#!/bin/sh
# Container start-up for the DermaCare web app.
# Every start creates a fresh SQLite database with the demo data (free hosts have no
# permanent disk, so data added on the live site is reset whenever the server restarts).
set -e
cd /var/www/html

# Listen on the port the host gives us (Render sets $PORT)
PORT="${PORT:-80}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Laravel's working folders (empty folders are not stored in Git)
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/app/private storage/app/public storage/logs bootstrap/cache

# Build .env from the example with production settings
cp .env.example .env
set_env() { sed -i "s|^#\? \?$1=.*|$1=$2|" .env; }
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost}}"
set_env LOG_CHANNEL stderr
set_env LOG_LEVEL warning
set_env AI_SERVICE_URL "${AI_SERVICE_URL:-http://127.0.0.1:8001}"
set_env AI_SERVICE_CONNECT_TIMEOUT 2
php artisan key:generate --force

# Fresh database with demo accounts (password for all: "password")
rm -f database/database.sqlite
touch database/database.sqlite
php artisan migrate:fresh --seed --force

# Cache config and views for speed, then hand the writable folders to Apache
php artisan config:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
