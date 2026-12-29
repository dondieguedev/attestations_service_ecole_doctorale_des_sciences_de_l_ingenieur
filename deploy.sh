#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/home/ubuntu/projets/ED_SDI/attestations_service"
DOMAIN="service-attestation-ed-sdi.epac-uac-optica-chapter.bj"

cd "$APP_DIR"

php artisan down --retry=60

git fetch origin main
git reset --hard origin/main
git clean -fd -e .env -e deploy.sh -e storage -e public/build

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
npm ci --silent
npm run build

php artisan migrate --force
php artisan storage:link --force
php artisan config:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

sudo chown -R ubuntu:www-data storage bootstrap/cache public/build
chmod -R 775 storage bootstrap/cache
chmod -R 755 public/build

sudo systemctl reload php8.4-fpm

php artisan up

printf 'Deploiement termine pour %s a %s\n' "$DOMAIN" "$(date)"
