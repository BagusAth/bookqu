#!/usr/bin/env bash
# Daily backup of the database and the uploads, for the hosting cron (BQ-019, docs/operations/operations.md §6).
# It runs as a shell script because the hosting disables proc_open, so PHP cannot start mysqldump.
#
#   bash scripts/backup.sh [backup folder]
#
# The folder defaults to ../db-backups/daily, outside the web root. DB_KEEP_DAYS (14) and UPLOADS_KEEP_DAYS (7) say how
# long files stay. Old files are removed only after the new backup has been checked.
set -Eeuo pipefail
umask 077

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TARGET="${1:-$APP_DIR/../db-backups/daily}"
STAMP="$(date +%Y%m%d-%H%M%S)"
mkdir -p "$TARGET"
chmod 700 "$TARGET"
TARGET="$(cd "$TARGET" && pwd)"

CNF="$(mktemp "$TARGET/.client-XXXXXX")"
PART="$TARGET/.part-$STAMP"
trap 'rm -f "$CNF" "$PART"-*' EXIT

DB_NAME="$(cd "$APP_DIR" && php scripts/database-client.php "$CNF")"
test -n "$DB_NAME"

mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --triggers --no-tablespaces "$DB_NAME" | gzip > "$PART-db"
gzip -t "$PART-db"
gunzip -c "$PART-db" | tail -n 1 | grep -q 'Dump completed'
mv "$PART-db" "$TARGET/bookqu-$STAMP.sql.gz"

if [ -d "$APP_DIR/storage/app" ]; then
  tar -czf "$PART-uploads" -C "$APP_DIR/storage" app
  gzip -t "$PART-uploads"
  mv "$PART-uploads" "$TARGET/uploads-$STAMP.tar.gz"
fi

find "$TARGET" -maxdepth 1 -name 'bookqu-*.sql.gz' -mtime +"${DB_KEEP_DAYS:-14}" -delete
find "$TARGET" -maxdepth 1 -name 'uploads-*.tar.gz' -mtime +"${UPLOADS_KEEP_DAYS:-7}" -delete
echo "Backup done: $TARGET/bookqu-$STAMP.sql.gz"
