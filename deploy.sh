#!/usr/bin/env bash
# Implantação do painel Ora (adminorarun) no servidor: /opt/adminorarun, contêiner adminorarun-app-1.
#
#   ./deploy.sh                    backup do sqlite, atualiza o código, reconstrói e sobe, espera o healthcheck
#   ./deploy.sh --rollback         volta para a imagem anterior (adminorarun-admin:previous)
#   ./deploy.sh --backup           só o backup do sqlite do painel
#   ./deploy.sh --branch <nome>    branch a implantar (padrão: main, ou $ADMINORARUN_BRANCH)
#   ./deploy.sh --no-backup        não faz o backup antes de implantar
#   ./deploy.sh --no-git           não atualiza o código (usa a árvore como está)
#
# Requer .env.docker no diretório do painel (copie de .env.docker.example). Nunca o commite.
set -euo pipefail
export MSYS_NO_PATHCONV=1  # Git Bash no Windows (testes locais) não deve reescrever caminhos do contêiner

APP_DIR="${ADMINORARUN_DIR:-/opt/adminorarun}"
BRANCH="${ADMINORARUN_BRANCH:-main}"
IMAGE="adminorarun-admin"
CONTAINER="adminorarun-app-1"
BACKUP_DIR="${ADMINORARUN_BACKUP_DIR:-$APP_DIR/backups}"
BACKUP_KEEP=14
HEALTH_TIMEOUT="${ADMINORARUN_HEALTH_TIMEOUT:-120}"

ACTION="deploy"
DO_BACKUP=1
DO_GIT=1

while [ $# -gt 0 ]; do
    case "$1" in
        --rollback) ACTION="rollback" ;;
        --backup) ACTION="backup" ;;
        --no-backup) DO_BACKUP=0 ;;
        --no-git) DO_GIT=0 ;;
        --branch)
            [ $# -ge 2 ] || { echo "--branch exige um nome." >&2; exit 2; }
            BRANCH="$2"
            shift
            ;;
        -h | --help)
            sed -n '2,12p' "$0"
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
[ -f .env.docker ] || die ".env.docker não existe em $APP_DIR (copie de .env.docker.example e preencha)."

compose() { docker compose --env-file .env.docker "$@"; }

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
    tmp="/tmp/backup-$stamp.sqlite"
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
