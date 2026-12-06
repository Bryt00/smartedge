#!/usr/bin/env bash
# ==============================================================================
# SmartEdge Tech Academy — Automated Database & Private Storage Backup Script
# ==============================================================================
# Creates a timestamped PostgreSQL custom-format dump (.dump) and private storage
# archive (.tar.gz — admission letter templates, applicant documents, submissions)
# and prunes backups older than RETENTION_DAYS (default: 14).
# ==============================================================================

set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
APP_DIR="${PROJECT_ROOT}/laravel"
BACKUP_ROOT="${BACKUP_ROOT:-${PROJECT_ROOT}/backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
TIMESTAMP="$(date -u +%Y%m%d_%H%M%S)"

mkdir -p "${BACKUP_ROOT}"
chmod 700 "${BACKUP_ROOT}"

read_env_val() {
  grep -E "^$1=" "${APP_DIR}/.env" | tail -n 1 | cut -d'=' -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//" || true
}

DB_HOST="$(read_env_val DB_HOST)"
DB_PORT="$(read_env_val DB_PORT)"
DB_NAME="$(read_env_val DB_DATABASE)"
DB_USER="$(read_env_val DB_USERNAME)"
DB_PASS="$(read_env_val DB_PASSWORD)"

DB_DUMP_FILE="${BACKUP_ROOT}/smartedge_db_${TIMESTAMP}.dump"
STORAGE_ARCHIVE="${BACKUP_ROOT}/smartedge_storage_${TIMESTAMP}.tar.gz"

export PGPASSWORD="${DB_PASS}"
pg_dump \
  -h "${DB_HOST:-127.0.0.1}" \
  -p "${DB_PORT:-5432}" \
  -U "${DB_USER:-postgres}" \
  -Fc \
  -f "${DB_DUMP_FILE}" \
  "${DB_NAME}"
unset PGPASSWORD

chmod 600 "${DB_DUMP_FILE}"

if [[ -d "${APP_DIR}/storage/app" ]]; then
  tar -czf "${STORAGE_ARCHIVE}" -C "${APP_DIR}/storage" app
  chmod 600 "${STORAGE_ARCHIVE}"
fi

# Prune expired backups
find "${BACKUP_ROOT}" -type f \( -name "*.dump" -o -name "*.tar.gz" \) -mtime +"${RETENTION_DAYS}" -delete

echo "[OK] Backup completed: ${DB_DUMP_FILE} ($(du -h "${DB_DUMP_FILE}" | cut -f1))"
