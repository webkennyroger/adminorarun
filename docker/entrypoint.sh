#!/bin/sh
# Entrada do contêiner do painel: prepara o sqlite, migra, cria o administrador e sobe o servidor.
set -e

cd /app

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY ausente: gere com 'php artisan key:generate --show' e coloque em .env.docker." >&2
    exit 1
fi

# Garante a estrutura de storage (o volume nomeado pode começar vazio) e o arquivo do sqlite.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs "$(dirname "$DB_DATABASE")"
touch "$DB_DATABASE"

# Imagens enviadas (avatares, fotos) ficam em storage/app/public e são servidas por public/storage.
[ -e public/storage ] || php artisan storage:link --quiet

# Descarta caches de um start anterior (reinício do mesmo contêiner) antes de migrar/semear.
# Não usa optimize:clear: ele limpa o cache de dados, que mora numa tabela ainda não migrada.
rm -f bootstrap/cache/config.php bootstrap/cache/events.php bootstrap/cache/routes-v7.php
php artisan view:clear --quiet

echo "Rodando migrações do banco do painel (sqlite)..."
php artisan migrate --force

# Primeiro administrador: só se a classe existir e as credenciais estiverem definidas.
# O seeder deve ser idempotente (não duplicar nem trocar a senha de quem já existe).
if [ -f database/seeders/AdminSeeder.php ] && [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
    echo "Garantindo o administrador inicial..."
    php artisan db:seed --class=AdminSeeder --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

echo "Iniciando o servidor..."
exec "$@"
