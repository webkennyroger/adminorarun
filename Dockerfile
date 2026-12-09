# Imagem de produção do painel Ora (Laravel + FrankenPHP).
# O TLS é do Caddy compartilhado do ORAX; aqui o servidor escuta só HTTP na porta 80.

# ---- Estágio 1: dependências PHP (sem dev) ----
# --ignore-platform-reqs: aqui só se baixam os pacotes; as extensões são verificadas no estágio final.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# ---- Estágio 2: front-end (Vite/Tailwind) ----
# O resources/css/app.css importa o CSS do Flux de vendor/, por isso o vendor entra aqui.
FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---- Estágio 3: aplicação ----
FROM dunglas/frankenphp:1-php8.4-bookworm AS app

# Usado pelo deploy.sh para limpar só as imagens deste painel.
LABEL app.adminorarun=panel

RUN install-php-extensions pdo_pgsql pdo_sqlite mbstring intl bcmath gd zip opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

WORKDIR /app

COPY --from=vendor /app/vendor ./vendor
COPY . .
# Troca o build versionado no git pelo gerado a partir do código desta versão.
COPY --from=assets /build/public/build ./public/build

RUN composer dump-autoload --no-dev --optimize \
    && php artisan package:discover --ansi \
    && rm -f /usr/bin/composer

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-orarun.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Diretórios graváveis (storage e sqlite do painel viram volumes nomeados) e execução sem root.
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache database/sqlite \
        /data/caddy /config/caddy \
    \&\& ln -sfn /app/storage/app/public /app/public/storage 
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data storage bootstrap/cache database/sqlite /data /config

ENV DB_DATABASE=/app/database/sqlite/database.sqlite

USER www-data
EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up > /dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
