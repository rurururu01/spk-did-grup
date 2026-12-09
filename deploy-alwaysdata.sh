#!/usr/bin/env bash
set -euo pipefail

echo "=== Setup Produksi SPK DID Grup di Alwaysdata ==="

if [ ! -f ".env" ]; then
    echo "File .env belum ada. Menyalin dari .env.example..."
    cp .env.example .env
    echo "Silakan edit file .env (APP_URL, DB_*, GEMINI_API_KEY) terlebih dahulu, lalu jalankan ulang script ini."
    exit 1
fi

composer install --no-dev --optimize-autoloader --no-interaction

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan db:seed --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "=== Selesai! Arahkan Alwaysdata Web Site Root ke folder $(pwd)/public ==="
