#!/usr/bin/env bash
set -euo pipefail

# Restores a custom-format dump into a separate empty database.
# Usage: ./scripts/restore.sh backups/seri_ilmu_cmms_20261119T000000Z.dump [restore_db]
#
# Never restore over the live marking database. The target defaults to
# seri_ilmu_cmms_restore_check and is recreated from scratch.

cd "$(dirname "$0")/.."

if [ "$#" -lt 1 ]; then
    echo "Usage: $0 <dump-file> [restore-database]" >&2
    exit 1
fi

DUMP_FILE="$1"
RESTORE_DB="${2:-seri_ilmu_cmms_restore_check}"

if [ ! -f "$DUMP_FILE" ]; then
    echo "Dump file not found: $DUMP_FILE" >&2
    exit 1
fi

# shellcheck disable=SC1091
set -a
. ./.env
set +a

DB_USER="${DB_USERNAME:-cmms}"
DB_NAME="${DB_DATABASE:-seri_ilmu_cmms}"

if [ "$RESTORE_DB" = "$DB_NAME" ]; then
    echo "Refusing to restore over the live database ($DB_NAME)." >&2
    exit 1
fi

docker compose cp "$DUMP_FILE" "db:/tmp/cmms_restore.dump"

docker compose exec -T db psql \
    --username="$DB_USER" \
    --dbname=postgres \
    -v ON_ERROR_STOP=1 \
    -c "DROP DATABASE IF EXISTS \"${RESTORE_DB}\";" \
    -c "CREATE DATABASE \"${RESTORE_DB}\";"

docker compose exec -T db pg_restore \
    --username="$DB_USER" \
    --dbname="$RESTORE_DB" \
    --no-owner \
    --no-acl \
    --exit-on-error \
    /tmp/cmms_restore.dump

docker compose exec -T db rm -f /tmp/cmms_restore.dump

echo "Restore complete into separate database: $RESTORE_DB"
echo "Compare record counts, a closed work order, plan baselines and stock balances."
echo "Run the synthetic verification query below, then point a temporary app container at the restore database:"
echo "  SELECT COUNT(*) FROM work_orders; SELECT COUNT(*) FROM spare_movements;"
