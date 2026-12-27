#!/usr/bin/env bash
# Proves that a database backup can be restored (BQ-019, docs/operations/operations.md §6).
# It loads the backup into a separate, EMPTY database and never touches the one the application uses.
#
#   bash scripts/restore-check.sh <backup.sql.gz> <empty database>
set -Eeuo pipefail
umask 077

BACKUP="${1:?Name the backup file}"
CHECK_DB="${2:?Name an empty database}"
[[ "$CHECK_DB" =~ ^[A-Za-z0-9_]+$ ]] || { echo "The database name may hold letters, digits and _ only." >&2; exit 1; }
BACKUP="$(cd "$(dirname "$BACKUP")" && pwd)/$(basename "$BACKUP")"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT

APP_DB="$(cd "$APP_DIR" && php scripts/database-client.php "$CNF")"
if [ "$(printf '%s' "$CHECK_DB" | tr '[:upper:]' '[:lower:]')" = "$(printf '%s' "$APP_DB" | tr '[:upper:]' '[:lower:]')" ]; then
  echo "Refused: $CHECK_DB is the database of the application." >&2
  exit 1
fi

query() { mysql --defaults-extra-file="$CNF" --batch --skip-column-names "$CHECK_DB" -e "$1" | tr -d '\r'; }
if [ "$(query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$CHECK_DB'")" != "0" ]; then
  echo "Refused: $CHECK_DB is not empty." >&2
  exit 1
fi

gunzip -c "$BACKUP" | mysql --defaults-extra-file="$CNF" "$CHECK_DB"
WANTED="$(gunzip -c "$BACKUP" | grep -c '^CREATE TABLE')"
FOUND="$(query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$CHECK_DB' AND table_type = 'BASE TABLE'")"
if [ "$WANTED" != "$FOUND" ]; then
  echo "The backup holds $WANTED tables but $FOUND were restored." >&2
  exit 1
fi

echo "Restore works: $FOUND tables."
for table in tenants users bookings payments refunds; do
  echo "  $table: $(query "SELECT COUNT(*) FROM $table") rows"
done
echo "Compare these with the application, then empty $CHECK_DB."
