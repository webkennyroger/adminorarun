#!/usr/bin/env bash
# Restaura o sqlite e/ou a mídia do painel Ora a partir de backups do deploy.sh.
# Rode com o contêiner PARADO (ver docs/DEPLOY.md). Trabalha só com caminhos de arquivo: nada de docker aqui,
# por isso também roda dentro de um contêiner auxiliar com os volumes montados, ou em testes, num diretório temporário.
#
#   scripts/restore.sh --sqlite backups/sqlite-AAAAMMDD-HHMMSS.sqlite --db /db/database.sqlite
#   scripts/restore.sh --media backups/media-AAAAMMDD-HHMMSS.tar.gz --media-dir /storage/app/public
#   Opções: --chown UID:GID   dono dos arquivos restaurados (só se rodar como root; no contêiner, www-data = 33:33)
#
# O banco e a mídia atuais NÃO são apagados: são renomeados para <nome>.pre-restore-<data> e podem ser conferidos
# ou removidos depois. Os arquivos -wal/-shm do banco antigo também são afastados (WAL antigo corromperia o restaurado).
set -euo pipefail

SQLITE_BACKUP=""
DB_PATH=""
MEDIA_BACKUP=""
MEDIA_DIR=""
OWNER=""

die() { printf 'ERRO: %s\n' "$*" >&2; exit 1; }

need_value() { [ "$1" -ge 2 ] || die "$2 exige um valor."; }

while [ $# -gt 0 ]; do
    case "$1" in
        --sqlite) need_value $# "$1"; SQLITE_BACKUP="$2"; shift ;;
        --db) need_value $# "$1"; DB_PATH="$2"; shift ;;
        --media) need_value $# "$1"; MEDIA_BACKUP="$2"; shift ;;
        --media-dir) need_value $# "$1"; MEDIA_DIR="$2"; shift ;;
        --chown) need_value $# "$1"; OWNER="$2"; shift ;;
        -h | --help)
            sed -n '2,11p' "$0"
            exit 0
            ;;
        *) die "opção desconhecida: $1" ;;
    esac
    shift
done

[ -n "$SQLITE_BACKUP" ] || [ -n "$MEDIA_BACKUP" ] || die "informe --sqlite e/ou --media (use --help)."
[ -z "$SQLITE_BACKUP" ] || [ -n "$DB_PATH" ] || die "--sqlite exige --db <destino>."
[ -z "$MEDIA_BACKUP" ] || [ -n "$MEDIA_DIR" ] || die "--media exige --media-dir <destino>."

STAMP="$(date +%Y%m%d-%H%M%S)"

# Valida TUDO antes de tocar em qualquer coisa.
if [ -n "$SQLITE_BACKUP" ]; then
    [ -s "$SQLITE_BACKUP" ] || die "backup do sqlite ausente ou vazio: $SQLITE_BACKUP"
    [ "$(head -c 15 "$SQLITE_BACKUP")" = "SQLite format 3" ] || die "não parece um banco sqlite: $SQLITE_BACKUP"
    if command -v sqlite3 > /dev/null 2>&1; then
        [ "$(sqlite3 -readonly "$SQLITE_BACKUP" 'PRAGMA integrity_check;' 2>&1)" = "ok" ] \
            || die "integrity_check falhou no backup do sqlite."
    fi
fi
if [ -n "$MEDIA_BACKUP" ]; then
    [ -s "$MEDIA_BACKUP" ] || die "backup da mídia ausente ou vazio: $MEDIA_BACKUP"
    tar -tzf - < "$MEDIA_BACKUP" > /dev/null 2>&1 || die "tar.gz da mídia inválido: $MEDIA_BACKUP"
fi

set_owner() {
    [ -z "$OWNER" ] || [ "$(id -u)" -ne 0 ] || chown -R "$OWNER" "$@"
}

if [ -n "$SQLITE_BACKUP" ]; then
    mkdir -p "$(dirname "$DB_PATH")"
    for f in "$DB_PATH" "$DB_PATH-wal" "$DB_PATH-shm"; do
        if [ -e "$f" ]; then mv "$f" "$f.pre-restore-$STAMP"; fi
    done
    cp "$SQLITE_BACKUP" "$DB_PATH"
    set_owner "$DB_PATH"
    echo "sqlite restaurado em $DB_PATH (o anterior ficou em $DB_PATH.pre-restore-$STAMP, se existia)."
fi

if [ -n "$MEDIA_BACKUP" ]; then
    # Extrai num diretório irmão e só então troca, para uma falha no meio não deixar a mídia pela metade.
    NEW_DIR="$MEDIA_DIR.restoring-$STAMP"
    mkdir -p "$NEW_DIR"
    if ! tar -xzf - -C "$NEW_DIR" < "$MEDIA_BACKUP"; then
        rm -rf "$NEW_DIR"
        die "falha ao extrair a mídia; nada foi alterado."
    fi
    if [ -e "$MEDIA_DIR" ]; then mv "$MEDIA_DIR" "$MEDIA_DIR.pre-restore-$STAMP"; fi
    mv "$NEW_DIR" "$MEDIA_DIR"
    set_owner "$MEDIA_DIR"
    echo "mídia restaurada em $MEDIA_DIR (a anterior ficou em $MEDIA_DIR.pre-restore-$STAMP, se existia)."
fi
