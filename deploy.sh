#!/bin/bash
set -e

BACKEND_DIR="/var/www/backendArteEstetica"
FRONTEND_DIR="/var/www/arteEstetica"
PM2_APP="arte-estetica-nuxt"

falhar() {
  echo "ERRO: $1" >&2
  exit 1
}

# A API vem antes do front: o site novo pode depender de rotas ou campos novos.
echo "== Deploy do backend =="
cd "$BACKEND_DIR"
git pull origin main

# Confere os .env antes de instalar ou migrar qualquer coisa.
[ -f .env ] || falhar "$BACKEND_DIR/.env não existe. Veja o DEPLOY.md."
grep -Eq '^APP_ENV=production[[:space:]]*$' .env || falhar "APP_ENV precisa ser production."
grep -Eq '^APP_DEBUG=false[[:space:]]*$' .env || falhar "APP_DEBUG precisa ser false."
grep -Eq '^TRUSTED_PROXIES=[0-9a-fA-F]' .env || falhar "TRUSTED_PROXIES precisa ter o IP do servidor do Nuxt."
[ -f "$FRONTEND_DIR/.env" ] || falhar "$FRONTEND_DIR/.env não existe (o build do Nuxt lê dele)."
grep -Eq '^NUXT_PUBLIC_API_BASE_URL=https://' "$FRONTEND_DIR/.env" || falhar "NUXT_PUBLIC_API_BASE_URL precisa ser uma URL https."
grep -Eq '^NUXT_PUBLIC_SITE_URL=https://' "$FRONTEND_DIR/.env" || falhar "NUXT_PUBLIC_SITE_URL precisa ser uma URL https."
if grep -q 'SEU-DOMINIO' .env "$FRONTEND_DIR/.env"; then
  falhar "ainda há SEU-DOMINIO em um dos .env. Troque pelo domínio real."
fi

composer install --no-dev --optimize-autoloader
php artisan migrate --force
[ -L public/storage ] || php artisan storage:link
php artisan config:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
echo "Deploy do backend concluido."

echo "== Deploy do frontend =="
cd "$FRONTEND_DIR"
git pull origin main
npm install
npm run build
pm2 restart "$PM2_APP"
echo "Deploy do frontend concluido."

echo "Deploy completo (backend + frontend) concluido."
