# Implantação do painel Ora (adminorarun)

O painel roda em um contêiner Docker no mesmo servidor (VPS Ubuntu 24.04) dos outros painéis Laravel. O HTTPS
não é do painel: é do Caddy compartilhado do ORAX.

## Arquitetura

```
Internet :443
   │
   ▼
Caddy do ORAX (FrankenPHP/Caddy, escuta 80/443 e faz o HTTPS)
   │  reverse_proxy pela rede Docker externa  oraxadmin_default
   ▼
adminorarun-app-1  (FrankenPHP, HTTP puro na porta 80)
   ├── volume adminorarun_sqlite   → banco do painel (administradores, sessões, cache, auditoria)
   ├── volume adminorarun_storage  → storage do Laravel (logs de arquivo, cache de views)
   └── conexão externa             → Postgres do Supabase hospedado (papel admin_panel, pelo pooler)
```

- Projeto compose `adminorarun`, serviço `app`, contêiner `adminorarun-app-1`, imagem `adminorarun-admin:latest`.
- A porta 80 do contêiner também é publicada **só em loopback** (`127.0.0.1:8081`), para teste local no servidor.
- Dentro do contêiner o Caddy interno tem `auto_https off` e `admin off` (`docker/Caddyfile`); o TLS termina no ORAX.
- O contêiner roda sem root (`www-data`). O Laravel confia nos cabeçalhos `X-Forwarded-*` do proxy
  (`TRUSTED_PROXIES`, lido em `bootstrap/app.php`).
- O front-end (Vite/Tailwind) é compilado dentro do `docker build` (estágio Node 22), não vem do `public/build`
  versionado: assim o build sempre corresponde ao código implantado.
- Healthcheck: `GET /up` (health check do Laravel). Ele **não consulta nenhum banco**; se o Supabase cair, o
  painel continua "saudável" e as telas que dependem dele é que mostram erro.

## Bloco no Caddyfile do ORAX

No Caddyfile do contêiner do ORAX (fora deste repositório), junto aos blocos dos outros painéis:

```
orarun.kennyroger.com.br {
	reverse_proxy adminorarun-app-1:80
}
```

Depois de editar, recarregue o Caddy do ORAX pelo procedimento dele. O DNS de `orarun.kennyroger.com.br` precisa
apontar para o servidor. O contêiner do ORAX e o do painel precisam estar na rede `oraxadmin_default`
(o `compose.yaml` já entra nela como rede externa `proxy`).

## Variáveis

Tudo fica em `.env.docker` (não versionado; modelo em `.env.docker.example`). Resumo:

| Grupo | Variáveis |
|---|---|
| Aplicação | `APP_KEY`, `APP_URL` (https), `APP_ENV=production`, `APP_DEBUG=false`, `TRUSTED_PROXIES` |
| Logs | `LOG_CHANNEL=stderr` (ver com `docker compose logs`) |
| Banco do painel (sqlite) | `DB_CONNECTION=sqlite`, `DB_DATABASE=/app/database/sqlite/database.sqlite` |
| Supabase (banco do app) | `SUPABASE_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD/SSLMODE`, `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY` |
| Primeiro administrador | `ADMIN_EMAIL`, `ADMIN_PASSWORD` |
| Compose | `ADMINORARUN_BIND_ADDRESS`, `ADMINORARUN_HTTP_PORT`, `ADMINORARUN_PROXY_NETWORK` |

Observações:

- Valores com `$` precisam de aspas simples (`ADMIN_PASSWORD='abc$def'`), porque o compose interpola o arquivo.
- `QUEUE_CONNECTION=sync`: não há worker de fila no contêiner. `BROADCAST_CONNECTION=null`: sem Reverb.
- O `deploy.sh` e os comandos manuais usam `docker compose --env-file .env.docker ...` para que o compose também
  leia as variáveis `ADMINORARUN_*`.

## Primeira subida

No servidor, como usuário que acessa o Docker:

```bash
sudo mkdir -p /opt/adminorarun && sudo chown "$USER" /opt/adminorarun
git clone https://github.com/webkennyroger/adminorarun.git /opt/adminorarun
cd /opt/adminorarun

cp .env.docker.example .env.docker
chmod 600 .env.docker
# constrói a imagem e gera a APP_KEY (o --entrypoint pula a checagem de APP_KEY do entrypoint)
docker compose --env-file .env.docker build
docker compose --env-file .env.docker run --rm --no-deps --entrypoint php app artisan key:generate --show
# edite .env.docker: APP_KEY, APP_URL, SUPABASE_*, ADMIN_EMAIL, ADMIN_PASSWORD

./deploy.sh --no-backup
```

O entrypoint (`docker/entrypoint.sh`) faz, a cada início do contêiner:

1. exige `APP_KEY` e cria o arquivo sqlite se não existir;
2. `php artisan migrate --force` (somente o sqlite do painel; **nunca** o Supabase);
3. se existir `database/seeders/AdminSeeder.php` **e** `ADMIN_EMAIL`/`ADMIN_PASSWORD` estiverem definidos,
   roda `php artisan db:seed --class=AdminSeeder --force`. O seeder deve ser idempotente (não duplicar o
   administrador nem trocar a senha de quem já existe). Ele roda antes do cache de configuração, então pode ler
   `env()`. Depois do primeiro acesso, pode-se esvaziar `ADMIN_PASSWORD` em `.env.docker`;
4. `config:cache`, `route:cache`, `view:cache`, `event:cache`;
5. sobe o FrankenPHP.

Conferência: `curl -fsS http://127.0.0.1:8081/up` no servidor e, pelo domínio, `https://orarun.kennyroger.com.br/login`.

## Atualização

```bash
cd /opt/adminorarun
./deploy.sh                 # branch main (ou ./deploy.sh --branch <nome>, ou ADMINORARUN_BRANCH)
```

O script, em ordem:

1. backup do sqlite do painel (`VACUUM INTO`, em `/opt/adminorarun/backups`, mantendo os 14 mais recentes);
2. `git fetch` + `git reset --hard origin/<branch>` (o `.env.docker` não é versionado e permanece);
3. guarda a imagem atual como `adminorarun-admin:previous` (só se o build gerar uma imagem diferente);
4. `docker compose build` e `docker compose up -d --no-build`;
5. espera o healthcheck ficar `healthy` (até 120 s). Se falhar e houver versão anterior, volta sozinho para ela.

Opções: `--no-backup`, `--no-git` (usa a árvore como está), `--backup` (só o backup), `--rollback`.

## Rollback

```bash
./deploy.sh --rollback
```

Reaponta `adminorarun-admin:latest` para `adminorarun-admin:previous` e sobe sem reconstruir. As migrações do
sqlite não são desfeitas; se uma migração nova precisar ser revertida, restaure o backup (abaixo) com o
contêiner parado.

## Backup e restauração do sqlite

```bash
./deploy.sh --backup        # cria backups/sqlite-AAAAMMDD-HHMMSS.sqlite
```

Pode ir no cron (por exemplo, diário). Restauração, com o contêiner parado:

```bash
cd /opt/adminorarun
docker compose --env-file .env.docker stop app
docker run --rm -v adminorarun_sqlite:/db -v "$PWD/backups:/backups:ro" debian:bookworm-slim \
  cp /backups/sqlite-AAAAMMDD-HHMMSS.sqlite /db/database.sqlite
docker compose --env-file .env.docker start app
```

(Se o arquivo restaurado ficar com dono diferente de `www-data` (uid 33), rode `chown 33:33 /db/database.sqlite` no
mesmo contêiner auxiliar.) O estado do app (perfis, posts, etc.) está no Supabase, que tem o backup próprio dele.

## Senha do papel `admin_panel` no Supabase hospedado

O painel não usa o `postgres` em produção: usa o papel `admin_panel`, criado pela migração do repositório do app
(sem senha utilizável). A senha é definida **uma vez, direto no banco**, e vai só para o `.env.docker` do
servidor; nunca para o git, para chats ou para arquivos de migração.

1. Gere uma senha longa e aleatória na sua máquina (sem caracteres que compliquem URLs, ou use aspas):

   ```bash
   openssl rand -base64 36 | tr -d '/+=' | cut -c1-40
   ```

2. Defina-a conectando como dono do banco (SQL Editor do painel do Supabase, ou `psql` com a string de conexão
   do projeto). Cole a senha só no momento de executar; evite deixá-la no histórico do shell
   (use `read -s` + `\set` no `psql`, ou o SQL Editor):

   ```sql
   ALTER ROLE admin_panel WITH PASSWORD '<senha-gerada>';
   ```

3. No `.env.docker` do servidor, configure o pooler (IPv4) do projeto:

   ```
   SUPABASE_DB_HOST=<host do pooler, em Project Settings > Database > Connection pooling>
   SUPABASE_DB_PORT=6543            # modo transação (o painel já desliga prepared statements nomeados)
   SUPABASE_DB_USERNAME=admin_panel.<ref-do-projeto>
   SUPABASE_DB_PASSWORD=<senha-gerada>
   SUPABASE_DB_SSLMODE=require
   ```

4. `docker compose --env-file .env.docker up -d` (recria o contêiner com as variáveis novas) e abra uma tela do
   painel que leia o Supabase para confirmar. Para trocar a senha depois, repita os passos 1 a 4.

A `SUPABASE_SERVICE_ROLE_KEY` (Project Settings > API) também vai só no `.env.docker`.

## Problemas comuns

- **Contêiner reiniciando:** `docker logs adminorarun-app-1`. Causa mais comum: `APP_KEY` vazio.
- **502 do Caddy do ORAX:** o contêiner não está na rede `oraxadmin_default` ou não está `healthy`
  (`docker compose --env-file .env.docker ps`).
- **Links/redirecionamentos em `http://`:** confira `APP_URL=https://...` e `TRUSTED_PROXIES`.
- **Tela do Supabase com erro, painel no ar:** esperado quando o banco do app está inacessível; confira host, porta,
  usuário (`admin_panel.<ref>`) e senha.
