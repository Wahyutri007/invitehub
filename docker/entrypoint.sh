#!/bin/sh
set -eu
cd /var/www/html
mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads
if [ ! -s storage/app/private/app-key ]; then
    (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/private/app-key)
fi
APP_KEY="$(cat storage/app/private/app-key)"
export APP_KEY
chown -R www-data:www-data storage bootstrap/cache public/uploads
php artisan app:install --no-interaction
chown -R www-data:www-data storage bootstrap/cache public/uploads
exec "$@"
