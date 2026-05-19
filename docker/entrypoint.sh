#!/bin/sh
set -e

for secret in private_key public_key encryption_key db_username db_password; do
    if [ ! -f "/run/secrets/$secret" ]; then
        echo "ERROR: secret '$secret' not found. Run: sh setup.sh"
        exit 1
    fi
done

DB_USERNAME=$(cat /run/secrets/db_username)
DB_PASSWORD=$(cat /run/secrets/db_password)
export DB_USERNAME DB_PASSWORD

echo "Waiting for MySQL..."
until php -r "new PDO('mysql:host=${DB_HOST};port=${DB_PORT:-3306};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');" 2>/dev/null; do
    sleep 2
done
echo "MySQL is ready."

cd /var/www

echo "Running migrations..."
php migrate.php

echo "Seeding database..."
php seed.php

exec "$@"
