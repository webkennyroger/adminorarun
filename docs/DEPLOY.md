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
   ├── volume adminorarun_sqlite   → banco (usuários, atividades; sessões e cache só se o env pedir `database`)
   ├── volume adminorarun_storage  → storage do Laravel (uploads em app/public, sessões e cache em arquivo, cache de views)
```

- Projeto compose `adminorarun`, serviço `app`, contêiner `adminorarun-app-1`, imagem `adminorarun-admin:latest`.
- A porta 80 do contêiner também é publicada **só em loopback** (`127.0.0.1:8081`), para teste local no servidor.
- Dentro do contêiner o Caddy interno tem `auto_https off` e `admin off` (`docker/Caddyfile`); o TLS termina no ORAX.
- O contêiner roda sem root (`www-data`). O Laravel confia nos cabeçalhos `X-Forwarded-*` do proxy
  (`TRUSTED_PROXIES`, lido em `bootstrap/app.php`).
- O front-end (Vite/Tailwind) é compilado dentro do `docker build` (estágio Node 22), não vem do `public/build`
  versionado: assim o build sempre corresponde ao código implantado.
- Healthcheck: `GET /up` (health check do Laravel), que não consulta o banco.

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
| Banco (sqlite) | `DB_CONNECTION=sqlite`, `DB_DATABASE=/app/database/sqlite/database.sqlite`; opcionais `DB_JOURNAL_MODE` (padrão `WAL`), `DB_BUSY_TIMEOUT` (padrão `5000` ms), `DB_SYNCHRONOUS` (padrão `NORMAL`) |
| Sessão e cache | `SESSION_DRIVER` e `CACHE_STORE` (padrão `file`; ver "Sessão e cache fora do sqlite") |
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
# edite .env.docker: APP_KEY, APP_URL, ADMIN_EMAIL, ADMIN_PASSWORD

./deploy.sh --no-backup
```

O entrypoint (`docker/entrypoint.sh`) faz, a cada início do contêiner:

1. exige `APP_KEY` e cria o arquivo sqlite se não existir;
2. `php artisan migrate --force` (sqlite);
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

1. backup do sqlite do painel (`VACUUM INTO`, em `/opt/adminorarun/backups`, mantendo os 14 mais recentes; com `ADMINORARUN_BACKUP_MEDIA=1` também a mídia);
2. `git fetch` + `git reset --hard origin/<branch>` (o `.env.docker` não é versionado e permanece);
3. guarda a imagem atual como `adminorarun-admin:previous` (só se o build gerar uma imagem diferente);
4. `docker compose build` e `docker compose up -d --no-build`;
5. espera o healthcheck ficar `healthy` (até 120 s). Se falhar e houver versão anterior, volta sozinho para ela.

Opções: `--no-backup`, `--no-git` (usa a árvore como está), `--backup` (só o backup), `--backup-media` (só a mídia), `--rollback`.

## Rollback

```bash
./deploy.sh --rollback
```

Reaponta `adminorarun-admin:latest` para `adminorarun-admin:previous` e sobe sem reconstruir. As migrações do
sqlite não são desfeitas; se uma migração nova precisar ser revertida, restaure o backup (abaixo) com o
contêiner parado.

## SQLite, sessão e cache

- **SQLite robusto:** a conexão sqlite usa por padrão `journal_mode=WAL`, `busy_timeout=5000` e
  `synchronous=NORMAL` (`config/database.php`; ajustáveis por `DB_JOURNAL_MODE`, `DB_BUSY_TIMEOUT`,
  `DB_SYNCHRONOUS`). O WAL cria `database.sqlite-wal`/`-shm` ao lado do banco, no mesmo volume. O backup
  (`VACUUM INTO`) é consistente com WAL; **nunca copie só o `.sqlite` de um banco em uso**, e ao restaurar os
  `-wal`/`-shm` antigos precisam sair (o `scripts/restore.sh` já os afasta).
- **Sessão e cache fora do sqlite:** os padrões agora são `SESSION_DRIVER=file` e `CACHE_STORE=file` (em
  `storage/framework/...`, no volume `storage`), para que cada requisição não dispute o único escritor do sqlite.
  O `.env.docker` do servidor continua com `database` explícito e **precisa ser trocado** para valer:
  `SESSION_DRIVER=file` e `CACHE_STORE=file` (e o mesmo em `.env.docker.example`). Depois de editar, basta
  `./deploy.sh --no-git --no-backup` (recria o contêiner). Efeito: os usuários logados serão deslogados uma vez; as
  linhas antigas de `sessions`/`cache` no sqlite ficam sem uso (podem ser limpas depois).
- **Logs do contêiner:** `compose.yaml` rotaciona o `json-file` (`max-size: 10m`, `max-file: 5`, ou seja até ~50 MB).
  Vale após recriar o contêiner.

## Backup e restauração (sqlite e mídia)

O que existe e onde: `backups/sqlite-AAAAMMDD-HHMMSS.sqlite` (cópia consistente do banco) e
`backups/media-AAAAMMDD-HHMMSS.tar.gz` (uploads públicos: o `storage/app/public` do contêiner, ou seja fotos,
vídeos e anexos). Os logs, sessões e cache não entram: são descartáveis.

```bash
./deploy.sh --backup        # sqlite (+ mídia, se ADMINORARUN_BACKUP_MEDIA=1)
./deploy.sh --backup-media  # só a mídia
```

Sem variáveis, o comportamento é o de sempre: `--backup` e o backup antes do deploy geram só o sqlite.

| Variável | Padrão | Efeito |
|---|---|---|
| `ADMINORARUN_BACKUP_KEEP` | `14` | quantos `sqlite-*` guardar |
| `ADMINORARUN_BACKUP_MEDIA_KEEP` | `7` | quantos `media-*` guardar (são maiores; o tar é completo, não incremental) |
| `ADMINORARUN_BACKUP_MEDIA` | `0` | `1` inclui a mídia em `--backup` e no backup antes do deploy |
| `BACKUP_REMOTE` | vazio | destino externo opcional, abaixo |

**Destino externo (opcional).** Os backups acima ficam no MESMO servidor: se o disco for perdido, vão junto. Defina
no ambiente de quem roda o `deploy.sh` (cron ou shell; o script não lê o `.env.docker`):
`BACKUP_REMOTE="rclone:<remoto>:<caminho>"` (usa `rclone copy`) ou `BACKUP_REMOTE="rsync:<usuário@host:/caminho>"`
(usa `rsync -a`). A credencial fica na configuração do próprio `rclone`/chave SSH do servidor; nada é guardado no
repositório. Só `sqlite-*.sqlite` e `media-*.tar.gz` são enviados, e nada é apagado no destino (aplique a retenção
lá). Sem `BACKUP_REMOTE`, `--backup`/`--backup-media` apenas avisam que os backups ficam só no servidor. Uma falha no
envio não derruba o deploy (só avisa); em `--backup`/`--backup-media` o comando sai com erro, para o cron alertar.

### Agendamento sugerido (nada é ativado pelo repositório)

Cron do host (`crontab -e` do usuário que acessa o Docker):

```cron
# backup diário (sqlite + mídia) às 03:15; BACKUP_REMOTE opcional
15 3 * * * cd /opt/adminorarun && ADMINORARUN_BACKUP_MEDIA=1 ./deploy.sh --backup >> backups/cron.log 2>&1
# uploads órfãos: aos domingos, só SIMULA (sem --delete); leia o resultado antes de apagar qualquer coisa
30 4 * * 0 docker exec adminorarun-app-1 php artisan storage:prune-orphans >> /opt/adminorarun/backups/prune.log 2>&1
```

Só passe `--delete` ao `storage:prune-orphans` depois de revisar a simulação e de ter um backup da mídia recente.

### Restaurar

O `scripts/restore.sh` trabalha com caminhos de arquivo e **não apaga nada**: o banco/mídia atuais são renomeados
para `*.pre-restore-<data>` (inclusive `-wal`/`-shm` antigos). Ele valida o backup (cabeçalho e `integrity_check` do
sqlite; `tar -t` da mídia) antes de mexer. Com o contêiner parado, usando um contêiner auxiliar com os volumes:

```bash
cd /opt/adminorarun
docker compose --env-file .env.docker stop app
docker run --rm \
  -v adminorarun_sqlite:/db -v adminorarun_storage:/storage \
  -v "$PWD/backups:/backups:ro" -v "$PWD/scripts:/scripts:ro" debian:bookworm-slim \
  bash /scripts/restore.sh \
    --sqlite /backups/sqlite-AAAAMMDD-HHMMSS.sqlite --db /db/database.sqlite \
    --media /backups/media-AAAAMMDD-HHMMSS.tar.gz --media-dir /storage/app/public \
    --chown 33:33
docker compose --env-file .env.docker start app
```

Use só `--sqlite ... --db ...` ou só `--media ... --media-dir ...` para restaurar apenas uma das partes. Conferido o
resultado, apague os `*.pre-restore-*` (dentro dos volumes) para liberar espaço. Para trazer o backup do destino
externo, copie o arquivo de volta para `backups/` com `rclone copy`/`rsync` antes.

### Testar a restauração periodicamente

`scripts/test-backup-restore.sh` faz o ciclo completo (backup pelo `deploy.sh`, restauração pelo `restore.sh`) em
diretório temporário, com dados falsos e um `docker` falso: não toca no servidor real, no Docker nem em `.env`.
Também roda na suíte (`php artisan test --filter=round-trip`). Isso prova os scripts, não os seus backups reais:
uma vez por mês, restaure o `sqlite-*` mais recente num diretório temporário
(`scripts/restore.sh --sqlite <arquivo> --db /tmp/teste/database.sqlite`) e confira se abre e passa no
`integrity_check`; faça o mesmo com o `media-*` (`--media-dir /tmp/teste/public`) e compare algumas fotos.

## Problemas comuns

- **Contêiner reiniciando:** `docker logs adminorarun-app-1`. Causa mais comum: `APP_KEY` vazio.
- **502 do Caddy do ORAX:** o contêiner não está na rede `oraxadmin_default` ou não está `healthy`
  (`docker compose --env-file .env.docker ps`).
- **Links/redirecionamentos em `http://`:** confira `APP_URL=https://...` e `TRUSTED_PROXIES`.
