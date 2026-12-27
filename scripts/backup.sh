#!/usr/bin/env bash
set -euo pipefail

# Creates a custom-format PostgreSQL dump outside the database volume.
# Run from the project root: ./scripts/backup.sh
#
# The script reads DB_DATABASE and DB_USERNAME from .env. The password is
# supplied to pg_dump through the container environment, not printed here.

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    echo ".env not found" >&2
    exit 1
fi

# shellcheck disable=SC1091
set -a
. ./.env
set +a

DB_NAME="${DB_DATABASE:-seri_ilmu_cmms}"
DB_USER="${DB_USERNAME:-cmms}"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUT_DIR="${BACKUP_DIR:-backups}"
OUT_FILE="${OUT_DIR}/${DB_NAME}_${STAMP}.dump"

mkdir -p "$OUT_DIR"

docker compose exec -T db pg_dump \
    --username="$DB_USER" \
    --dbname="$DB_NAME" \
    --format=custom \
    --compress=9 \
    --file="/tmp/cmms_backup.dump"

docker compose cp "db:/tmp/cmms_backup.dump" "$OUT_FILE"
docker compose exec -T db rm -f /tmp/cmms_backup.dump

echo "Backup written to $OUT_FILE"
echo "Keep a copy outside the Docker host and verify restoration before submission."
