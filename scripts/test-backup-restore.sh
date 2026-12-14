#!/usr/bin/env bash
# Exercício de backup -> restauração: prova que deploy.sh (--backup/--backup-media) + scripts/restore.sh devolvem
# o sqlite e a mídia idênticos. Roda só em diretório temporário, com dados falsos e um "docker" falso no PATH
# (que executa localmente o que o deploy.sh mandaria para o contêiner). Não toca no Docker, na rede nem em .env.
# Requer bash, php (pdo_sqlite) e tar. Rode periodicamente (ver docs/DEPLOY.md): scripts/test-backup-restore.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
T="$(mktemp -d)"
trap '[ -n "${KEEP:-}" ] || rm -rf "$T"' EXIT

# Caminhos "nativos" (no Windows/Git Bash o php e o tar precisam de C:/...).
native() { cygpath -m "$1" 2> /dev/null || printf '%s' "$1"; }
TN="$(native "$T")"

fail() { printf 'FALHOU: %s\n' "$*" >&2; exit 1; }
ok() { printf 'ok - %s\n' "$*"; }

mkdir -p "$T/app" "$T/bin" "$T/media/activities_media/2026" "$T/media/profile-photos" "$T/db"
echo "FAKE=1" > "$T/app/fake.env"

# docker falso: container "rodando"; "exec <nome> cmd..." roda cmd aqui.
cat > "$T/bin/docker" <<'SH'
#!/usr/bin/env bash
case "$1" in
    inspect) echo true ;;
    exec) shift 2; exec "$@" ;;
    *) echo "docker falso: comando não suportado: $*" >&2; exit 99 ;;
esac
SH
chmod +x "$T/bin/docker"

# rclone falso: "rclone copy <origem> fake:<pasta> [filtros]" copia os arquivos para a pasta (o remoto "fake:" é ignorado).
cat > "$T/bin/rclone" <<'SH'
#!/usr/bin/env bash
[ "$1" = "copy" ] || exit 98
dest="${3#fake:}"
mkdir -p "$dest"
cp "$2"/sqlite-*.sqlite "$2"/media-*.tar.gz "$dest"/ 2> /dev/null || true
SH
chmod +x "$T/bin/rclone"

# Dados falsos: sqlite em WAL com linhas, e mídia com texto e binário.
DB="$TN/db/database.sqlite"
php -r '
    $db = new PDO("sqlite:" . $argv[1]);
    $db->exec("PRAGMA journal_mode=WAL");
    $db->exec("CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)");
    for ($i = 1; $i <= 200; $i++) { $db->exec("INSERT INTO items (name) VALUES (\"item-$i-áé\")"); }
' "$DB"
printf 'foto falsa 1' > "$T/media/profile-photos/a.jpg"
printf 'video falso' > "$T/media/activities_media/2026/v.mp4"
head -c 20000 /dev/urandom > "$T/media/activities_media/2026/bin.dat"

dump_db() {
    php -r '
        $db = new PDO("sqlite:" . $argv[1]);
        foreach ($db->query("SELECT id, name FROM items ORDER BY id") as $r) { echo $r["id"], "|", $r["name"], "\n"; }
    ' "$1"
}
BEFORE_DB="$(dump_db "$DB")"

export PATH="$T/bin:$PATH"
export ADMINORARUN_DIR="$TN/app" ADMINORARUN_ENV_FILE=fake.env ADMINORARUN_BACKUP_DIR="$TN/backups"
export ADMINORARUN_MEDIA_PATH="$TN/media" ADMINORARUN_CONTAINER_TMP="$TN" DB_DATABASE="$DB"
unset BACKUP_REMOTE ADMINORARUN_BACKUP_MEDIA

# 1) Comportamento padrão: --backup gera só o sqlite, e avisa que não há destino externo.
out="$("$ROOT/deploy.sh" --backup 2>&1)"
ls "$T"/backups/sqlite-*.sqlite > /dev/null || fail "sem backup do sqlite"
ls "$T"/backups/media-*.tar.gz > /dev/null 2>&1 && fail "--backup não deveria gerar mídia por padrão"
case "$out" in *"BACKUP_REMOTE não definido"*) ;; *) fail "faltou o aviso de BACKUP_REMOTE ausente" ;; esac
ok "--backup padrão: só sqlite, avisa sobre o destino externo"

# 2) Mídia + destino externo (rclone falso).
BACKUP_REMOTE="rclone:fake:$TN/remote" "$ROOT/deploy.sh" --backup-media > /dev/null
ls "$T"/backups/media-*.tar.gz > /dev/null || fail "sem backup da mídia"
ls "$T"/remote/media-*.tar.gz > /dev/null || fail "mídia não chegou ao destino externo"
ls "$T"/backups/*.part > /dev/null 2>&1 && fail "sobrou arquivo .part"
ok "--backup-media gera o tar.gz e envia ao destino externo"

# 3) Retenção: com 3 backups antigos e ADMINORARUN_BACKUP_MEDIA_KEEP=2, ficam só os 2 mais recentes.
for n in 1 2 3; do
    touch -d "2020-01-0$n" "$T/backups/media-20200101-00000$n.tar.gz" 2> /dev/null \
        || touch -t "20200${n}010000" "$T/backups/media-20200101-00000$n.tar.gz"
done
ADMINORARUN_BACKUP_MEDIA_KEEP=2 "$ROOT/deploy.sh" --backup-media > /dev/null
[ "$(ls "$T"/backups/media-*.tar.gz | wc -l | tr -d ' ')" = "2" ] || fail "retenção da mídia não aplicada"
ok "retenção da mídia"

# 4) Destino externo inválido: avisa e falha só no envio, mantendo o backup local.
if BACKUP_REMOTE="ftp:x" "$ROOT/deploy.sh" --backup-media > /dev/null 2>&1; then fail "BACKUP_REMOTE inválido deveria falhar"; fi
ok "BACKUP_REMOTE inválido é rejeitado"

# 5) Restauração em outro lugar: conteúdo idêntico. Backups mais recentes de sqlite e mídia.
SQL_BK="$(ls -1t "$T"/backups/sqlite-*.sqlite | head -n 1)"
MEDIA_BK="$(ls -1t "$T"/backups/media-*.tar.gz | head -n 1)"
mkdir -p "$T/restored/db" "$T/restored/storage"
"$ROOT/scripts/restore.sh" --sqlite "$SQL_BK" --db "$TN/restored/db/database.sqlite" \
    --media "$MEDIA_BK" --media-dir "$TN/restored/storage/public" > /dev/null
[ "$(dump_db "$TN/restored/db/database.sqlite")" = "$BEFORE_DB" ] || fail "conteúdo do sqlite difere"
diff -r "$T/media" "$T/restored/storage/public" || fail "conteúdo da mídia difere"
ok "backup -> restauração: sqlite e mídia idênticos"

# 6) Restaurar por cima de um banco existente (com -wal/-shm velhos): o antigo é afastado, nada é apagado.
echo "lixo" > "$T/restored/db/database.sqlite-wal"
echo "lixo" > "$T/restored/db/database.sqlite-shm"
echo "arquivo novo depois do backup" > "$T/restored/storage/public/depois.txt"
"$ROOT/scripts/restore.sh" --sqlite "$SQL_BK" --db "$TN/restored/db/database.sqlite" \
    --media "$MEDIA_BK" --media-dir "$TN/restored/storage/public" > /dev/null
[ ! -e "$T/restored/db/database.sqlite-wal" ] || fail "-wal antigo continuou ao lado do banco restaurado"
ls "$T"/restored/db/database.sqlite-wal.pre-restore-* > /dev/null || fail "-wal antigo não foi guardado"
ls "$T"/restored/storage/public.pre-restore-*/depois.txt > /dev/null || fail "mídia anterior não foi guardada"
[ ! -e "$T/restored/storage/public/depois.txt" ] || fail "mídia restaurada não deveria ter o arquivo posterior"
[ "$(dump_db "$TN/restored/db/database.sqlite")" = "$BEFORE_DB" ] || fail "sqlite difere após restaurar por cima"
ok "restauração por cima guarda o estado anterior e remove WAL/SHM velhos"

# 7) Backup corrompido é recusado sem tocar no destino.
echo "isto não é um banco" > "$T/ruim.sqlite"
if "$ROOT/scripts/restore.sh" --sqlite "$T/ruim.sqlite" --db "$TN/restored/db/database.sqlite" > /dev/null 2>&1; then
    fail "backup inválido deveria ser recusado"
fi
[ "$(dump_db "$TN/restored/db/database.sqlite")" = "$BEFORE_DB" ] || fail "destino foi alterado por um backup inválido"
ok "backup inválido é recusado sem alterar o destino"

echo "Todos os testes de backup/restauração passaram."
