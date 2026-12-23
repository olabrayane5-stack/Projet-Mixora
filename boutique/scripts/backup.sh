#!/usr/bin/env bash
#
# Sauvegarde MIXORA (hébergement Linux) : base MySQL + images uploadées.
# À lancer par cron, par exemple chaque nuit à 2h :
#   0 2 * * * /home/mixora/scripts/backup.sh >> /home/mixora/backup.log 2>&1
#
# Variables facultatives :
#   BACKUP_DIR  dossier des sauvegardes (défaut : ~/mixora-backups)
#   KEEP_DAYS   nombre de jours conservés (défaut : 14)

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$HOME/mixora-backups}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"

# Lecture des identifiants MySQL depuis .env (sans charger tout le fichier).
env_value() {
    grep -E "^$1=" "$APP_DIR/.env" | tail -n 1 | cut -d '=' -f 2- | tr -d '"' || true
}

DB_HOST="$(env_value DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_value DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_NAME="$(env_value DB_DATABASE)"
DB_USER="$(env_value DB_USERNAME)"
DB_PASS="$(env_value DB_PASSWORD)"

if [ -z "$DB_NAME" ] || [ -z "$DB_USER" ]; then
    echo "Erreur : DB_DATABASE / DB_USERNAME introuvables dans $APP_DIR/.env" >&2
    exit 1
fi

echo "[$(date +'%Y-%m-%d %H:%M:%S')] Sauvegarde MIXORA vers $BACKUP_DIR"

# 1. Base de données (compressée).
MYSQL_PWD="$DB_PASS" mysqldump \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" \
    --single-transaction --routines --triggers \
    "$DB_NAME" | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz"
echo "  base : $BACKUP_DIR/db-$STAMP.sql.gz"

# 2. Images uploadées (storage/app/public : produits, rayons...).
tar czf "$BACKUP_DIR/uploads-$STAMP.tar.gz" -C "$APP_DIR/storage/app" public
echo "  uploads : $BACKUP_DIR/uploads-$STAMP.tar.gz"

# 3. Rétention.
find "$BACKUP_DIR" -type f -mtime +"$KEEP_DAYS" -delete

echo "[$(date +'%Y-%m-%d %H:%M:%S')] Terminé."
