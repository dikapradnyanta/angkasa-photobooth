#!/usr/bin/env bash
# Backup MongoDB (Atlas) staging + production -> /home/deploy/backups
# Dipanggil timer systemd harian (angkasabooth-backup.timer).
set -Eeuo pipefail

BACKUP_DIR="${BACKUP_DIR:-/home/deploy/backups}"
REPO_DIR="${REPO_DIR:-/home/deploy/angkasa-photobooth}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
MONGO_IMAGE="${MONGO_IMAGE:-mongo:7}"

mkdir -p "$BACKUP_DIR"
# Image mongo menjalankan perintah mongo* sebagai user 'mongodb' (uid 999),
# jadi folder backup harus milik uid itu, kalau tidak dump gagal
# "permission denied".
chown 999:999 "$BACKUP_DIR" 2>/dev/null || true
chmod 0750 "$BACKUP_DIR"
stamp="$(date -u +%Y%m%d-%H%M%S)"

dump_env() {
  local env_name="$1" env_file="$2" uri
  [ -f "$env_file" ] || { echo "[backup] lewati $env_name: $env_file tidak ada"; return 0; }
  uri="$(grep -E '^MONGODB_URI=' "$env_file" | head -1 | cut -d= -f2-)"
  [ -n "$uri" ] || { echo "[backup] lewati $env_name: MONGODB_URI kosong"; return 0; }

  echo "[backup] dump $env_name -> $BACKUP_DIR/$env_name-$stamp.gz"
  docker run --rm \
    -v "$BACKUP_DIR:/backup" \
    "$MONGO_IMAGE" \
    mongodump --uri="$uri" --archive="/backup/$env_name-$stamp.gz" --gzip --quiet

  ls -lh "$BACKUP_DIR/$env_name-$stamp.gz"
}

dump_env staging "$REPO_DIR/backend/.env"
dump_env production "$REPO_DIR/backend/.env.production"

echo "[backup] hapus arsip lama (> $RETENTION_DAYS hari)"
find "$BACKUP_DIR" -name '*.gz' -mtime "+$RETENTION_DAYS" -delete
df -h "$BACKUP_DIR" | tail -1
