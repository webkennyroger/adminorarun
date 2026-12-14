#!/usr/bin/env bash
# Implantação do painel Ora (adminorarun) no servidor: /opt/adminorarun, contêiner adminorarun-app-1.
#
#   ./deploy.sh                    backup do sqlite, atualiza o código, reconstrói e sobe, espera o healthcheck
#   ./deploy.sh --rollback         volta para a imagem anterior (adminorarun-admin:previous)
#   ./deploy.sh --backup           só o backup do sqlite do painel (e da mídia, se ADMINORARUN_BACKUP_MEDIA=1)
#   ./deploy.sh --backup-media     só o backup da mídia (uploads públicos, tar.gz)
#   ./deploy.sh --branch <nome>    branch a implantar (padrão: main, ou $ADMINORARUN_BRANCH)
#   ./deploy.sh --no-backup        não faz o backup antes de implantar
#   ./deploy.sh --no-git           não atualiza o código (usa a árvore como está)
#
# Requer .env.docker no diretório do painel (copie de .env.docker.example). Nunca o commite.
# Backup externo opcional: BACKUP_REMOTE="rclone:<remoto>:<caminho>" ou "rsync:<usuário@host:/caminho>" (ver docs/DEPLOY.md).
# Restauração: scripts/restore.sh (ver docs/DEPLOY.md).
set -euo pipefail
export MSYS_NO_PATHCONV=1  # Git Bash no Windows (testes locais) não deve reescrever caminhos do contêiner

APP_DIR="${ADMINORARUN_DIR:-/opt/adminorarun}"
BRANCH="${ADMINORARUN_BRANCH:-main}"
IMAGE="adminorarun-admin"
CONTAINER="adminorarun-app-1"
BACKUP_DIR="${ADMINORARUN_BACKUP_DIR:-$APP_DIR/backups}"
BACKUP_KEEP="${ADMINORARUN_BACKUP_KEEP:-14}"
BACKUP_MEDIA_KEEP="${ADMINORARUN_BACKUP_MEDIA_KEEP:-7}"
BACKUP_MEDIA="${ADMINORARUN_BACKUP_MEDIA:-0}"
MEDIA_PATH="${ADMINORARUN_MEDIA_PATH:-/app/storage/app/public}"
CONTAINER_TMP="${ADMINORARUN_CONTAINER_TMP:-/tmp}"
ENV_FILE="${ADMINORARUN_ENV_FILE:-.env.docker}"
BACKUP_REMOTE="${BACKUP_REMOTE:-}"
HEALTH_TIMEOUT="${ADMINORARUN_HEALTH_TIMEOUT:-120}"

ACTION="deploy"
DO_BACKUP=1
DO_GIT=1

while [ $# -gt 0 ]; do
    case "$1" in
        --rollback) ACTION="rollback" ;;
        --backup) ACTION="backup" ;;
        --backup-media) ACTION="backup-media" ;;
        --no-backup) DO_BACKUP=0 ;;
        --no-git) DO_GIT=0 ;;
        --branch)
            [ $# -ge 2 ] || { echo "--branch exige um nome." >&2; exit 2; }
            BRANCH="$2"
            shift
            ;;
        -h | --help)
            sed -n '2,15p' "$0"
            exit 0
            ;;
        *)
            echo "Opção desconhecida: $1" >&2
            exit 2
            ;;
    esac
    shift
done

log() { printf '\n==> %s\n' "$*"; }
die() { printf 'ERRO: %s\n' "$*" >&2; exit 1; }

cd "$APP_DIR" || die "diretório $APP_DIR não encontrado."
[ -f "$ENV_FILE" ] || die ".env.docker não existe em $APP_DIR (copie de .env.docker.example e preencha)."

compose() { docker compose --env-file "$ENV_FILE" "$@"; }

container_running() {
    [ "$(docker inspect --format '{{.State.Running}}' "$CONTAINER" 2>/dev/null || true)" = "true" ]
}

# Backup consistente do sqlite do painel (VACUUM INTO), guardando os $BACKUP_KEEP mais recentes.
backup_sqlite() {
    if ! container_running; then
        echo "Contêiner $CONTAINER não está rodando; sem backup (primeira subida?)."
        return 0
    fi
    mkdir -p "$BACKUP_DIR"
    local stamp tmp dest
    stamp="$(date +%Y%m%d-%H%M%S)"
    tmp="$CONTAINER_TMP/backup-$stamp.sqlite"
    dest="$BACKUP_DIR/sqlite-$stamp.sqlite"
    docker exec "$CONTAINER" php -r '
        $db = new PDO("sqlite:" . getenv("DB_DATABASE"));
        $db->exec("VACUUM INTO " . $db->quote($argv[1]));
    ' "$tmp"
    docker exec "$CONTAINER" cat "$tmp" > "$dest"
    docker exec "$CONTAINER" rm -f "$tmp"
    [ -s "$dest" ] || { rm -f "$dest"; die "backup vazio, abortando."; }
    echo "Backup: $dest"
    # shellcheck disable=SC2012
    ls -1t "$BACKUP_DIR"/sqlite-*.sqlite | tail -n +"$((BACKUP_KEEP + 1))" | xargs -r rm -f --
}

# Backup da mídia (uploads do disco público) em tar.gz completo, guardando os $BACKUP_MEDIA_KEEP mais recentes.
# O tar sai do contêiner para um .part e só vira media-*.tar.gz depois de validado.
backup_media() {
    if ! container_running; then
        echo "Contêiner $CONTAINER não está rodando; sem backup da mídia."
        return 0
    fi
    mkdir -p "$BACKUP_DIR"
    local stamp dest
    stamp="$(date +%Y%m%d-%H%M%S)"
    dest="$BACKUP_DIR/media-$stamp.tar.gz"
    if ! docker exec "$CONTAINER" tar -C "$MEDIA_PATH" -czf - . > "$dest.part"; then
        rm -f "$dest.part"
        die "falha ao empacotar a mídia ($MEDIA_PATH)."
    fi
    if [ ! -s "$dest.part" ] || ! tar -tzf - < "$dest.part" > /dev/null 2>&1; then
        rm -f "$dest.part"
        die "backup da mídia vazio ou inválido, abortando."
    fi
    mv "$dest.part" "$dest"
    echo "Backup da mídia: $dest"
    # shellcheck disable=SC2012
    ls -1t "$BACKUP_DIR"/media-*.tar.gz | tail -n +"$((BACKUP_MEDIA_KEEP + 1))" | xargs -r rm -f --
}

# Envia $BACKUP_DIR para o destino externo opcional (BACKUP_REMOTE). Sem a variável não faz nada.
# $1 = "warn" avisa quando não há destino configurado. Falha do destino externo não apaga nada local.
push_remote() {
    if [ -z "$BACKUP_REMOTE" ]; then
        [ "${1:-}" != "warn" ] || echo "BACKUP_REMOTE não definido: os backups ficam só neste servidor ($BACKUP_DIR)."
        return 0
    fi
    local kind target
    kind="${BACKUP_REMOTE%%:*}"
    target="${BACKUP_REMOTE#*:}"
    case "$kind" in
        rclone)
            command -v rclone > /dev/null 2>&1 || { echo "AVISO: rclone não instalado; backup externo não enviado." >&2; return 1; }
            rclone copy "$BACKUP_DIR" "$target" --include 'sqlite-*.sqlite' --include 'media-*.tar.gz'
            ;;
        rsync)
            command -v rsync > /dev/null 2>&1 || { echo "AVISO: rsync não instalado; backup externo não enviado." >&2; return 1; }
            rsync -a --include 'sqlite-*.sqlite' --include 'media-*.tar.gz' --exclude '*' "$BACKUP_DIR/" "$target"
            ;;
        *)
            echo "AVISO: BACKUP_REMOTE deve começar com rclone: ou rsync:; backup externo não enviado." >&2
            return 1
            ;;
    esac
    echo "Backup enviado para $BACKUP_REMOTE (arquivos já enviados não são removidos de lá)."
}

# Espera o healthcheck do contêiner ficar "healthy". Retorna 1 se falhar ou estourar o tempo.
wait_healthy() {
    local waited=0 status
    while [ "$waited" -lt "$HEALTH_TIMEOUT" ]; do
        status="$(docker inspect --format '{{if .State.Running}}{{if .State.Health}}{{.State.Health.Status}}{{else}}running{{end}}{{else}}stopped{{end}}' "$CONTAINER" 2>/dev/null || echo missing)"
        case "$status" in
            healthy) echo "Contêiner saudável."; return 0 ;;
            unhealthy | stopped | missing) echo "Contêiner em estado: $status"; return 1 ;;
        esac
        sleep 3
        waited=$((waited + 3))
    done
    echo "Tempo esgotado ($HEALTH_TIMEOUT s) esperando o healthcheck."
    return 1
}

rollback() {
    docker image inspect "$IMAGE:previous" > /dev/null 2>&1 || die "não há imagem $IMAGE:previous para voltar."
    log "Voltando para $IMAGE:previous"
    docker tag "$IMAGE:previous" "$IMAGE:latest"
    compose up -d --no-build
    wait_healthy || { docker logs --tail 50 "$CONTAINER" || true; die "o rollback não ficou saudável."; }
    echo "Rollback concluído. As migrações do sqlite não são desfeitas; se precisar, restaure um backup de $BACKUP_DIR."
}

case "$ACTION" in
    backup)
        backup_sqlite
        [ "$BACKUP_MEDIA" != "1" ] || backup_media
        push_remote warn || die "o envio para o destino externo falhou (os backups locais foram mantidos)."
        exit 0
        ;;
    backup-media)
        backup_media
        push_remote warn || die "o envio para o destino externo falhou (os backups locais foram mantidos)."
        exit 0
        ;;
    rollback)
        rollback
        exit 0
        ;;
esac

if [ "$DO_BACKUP" -eq 1 ]; then
    log "Backup do sqlite do painel"
    backup_sqlite
    [ "$BACKUP_MEDIA" != "1" ] || backup_media
    push_remote || echo "AVISO: o envio para o destino externo falhou; seguindo com a implantação."
fi

if [ "$DO_GIT" -eq 1 ]; then
    log "Atualizando o código (origin/$BRANCH)"
    git fetch origin "$BRANCH"
    git reset --hard "origin/$BRANCH"
fi
git log -1 --format='Versão: %h %s' || true

# Segura a imagem atual com uma tag temporária: sem ela o build pode soltá-la e ela se perde.
OLD_ID="$(docker image inspect --format '{{.Id}}' "$IMAGE:latest" 2>/dev/null || true)"
[ -z "$OLD_ID" ] || docker tag "$IMAGE:latest" "$IMAGE:pending"

log "Construindo a imagem"
compose build

NEW_ID="$(docker image inspect --format '{{.Id}}' "$IMAGE:latest")"
if [ -n "$OLD_ID" ] && [ "$OLD_ID" != "$NEW_ID" ]; then
    docker tag "$IMAGE:pending" "$IMAGE:previous"
    echo "Imagem anterior guardada como $IMAGE:previous"
fi
docker rmi "$IMAGE:pending" > /dev/null 2>&1 || true

log "Subindo o contêiner"
compose up -d --no-build

log "Esperando o healthcheck"
if wait_healthy; then
    log "Implantação concluída"
    docker image prune -f --filter 'label=app.adminorarun=panel' > /dev/null
    exit 0
fi

docker logs --tail 50 "$CONTAINER" || true
if docker image inspect "$IMAGE:previous" > /dev/null 2>&1 && [ "$OLD_ID" != "$NEW_ID" ]; then
    echo "A nova versão não ficou saudável; voltando para a anterior."
    rollback
    die "implantação falhou; a versão anterior foi restaurada."
fi
die "a nova versão não ficou saudável e não há versão anterior para restaurar."
