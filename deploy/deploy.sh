#!/usr/bin/env bash
# Deploy backend AngkasaBooth: deploy.sh <staging|production>
# Konfigurasi dibaca dari environment (diisi systemd dari /etc/angkasabooth-deploy.env).
set -Eeuo pipefail

ENVIRONMENT="${1:-}"
case "$ENVIRONMENT" in
  staging|production) ;;
  *) echo "environment tidak valid: '$ENVIRONMENT'"; exit 2 ;;
esac

trap 'rc=$?; echo "[deploy] GAGAL di baris $LINENO (exit $rc)"; exit $rc' ERR

# Satu deploy dalam satu waktu (lapis kedua selain lock di agent).
LOCK_FILE="${LOCK_FILE:-/var/lock/angkasabooth-deploy.lock}"
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
  echo "deploy lain sedang berjalan"
  exit 3
fi

REPO_DIR="${REPO_DIR:?REPO_DIR belum diisi}"
BUILD_ROOT="${BUILD_ROOT:?BUILD_ROOT belum diisi}"

# Alias git (github-angkasa) hanya ada di ssh config user deploy, jadi git
# selalu diarahkan ke sana supaya fetch jalan siapa pun yang memanggil.
export GIT_SSH_COMMAND="ssh -F /home/deploy/.ssh/config -o IdentitiesOnly=yes"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-angkasabooth-photobooth}"

if [ "$ENVIRONMENT" = "production" ]; then
  BRANCH="${BRANCH_PRODUCTION:-main}"
  HEALTH_URL="${HEALTH_URL_PRODUCTION:?HEALTH_URL_PRODUCTION belum diisi}"
  COMPOSE_FILE="${COMPOSE_FILE_PRODUCTION:?COMPOSE_FILE_PRODUCTION belum diisi}"
  SERVICE="${SERVICE_PRODUCTION:?SERVICE_PRODUCTION belum diisi}"
else
  BRANCH="${BRANCH_STAGING:-staging}"
  HEALTH_URL="${HEALTH_URL_STAGING:?HEALTH_URL_STAGING belum diisi}"
  COMPOSE_FILE="${COMPOSE_FILE_STAGING:?COMPOSE_FILE_STAGING belum diisi}"
  SERVICE="${SERVICE_STAGING:?SERVICE_STAGING belum diisi}"
fi

echo "[1/6] Fetch branch $BRANCH"
# docker compose memakai direktori berkas compose sebagai project directory.
cd "$(dirname "$COMPOSE_FILE")"
git -C "$REPO_DIR" fetch --prune origin "$BRANCH"
COMMIT_FULL="$(git -C "$REPO_DIR" rev-parse FETCH_HEAD)"
COMMIT="${COMMIT_FULL:0:7}"
echo "BRANCH=$BRANCH"
echo "COMMIT=$COMMIT"

echo "[2/6] Ekstrak backend/ commit $COMMIT"
BUILD_DIR="$BUILD_ROOT/$ENVIRONMENT"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT
mkdir -p "$BUILD_DIR/backend"
git -C "$REPO_DIR" archive "$COMMIT_FULL" backend | tar -x -C "$TMP_DIR"
# .env dan storage/ milik environment dipertahankan.
rsync -a --delete --exclude='.env' --exclude='storage/' "$TMP_DIR/backend/" "$BUILD_DIR/backend/"

echo "[3/6] Build image $SERVICE"
docker compose -f "$COMPOSE_FILE" build "$SERVICE"

echo "[4/6] Restart container $SERVICE"
docker compose -f "$COMPOSE_FILE" up -d --no-deps "$SERVICE"

echo "[5/6] php artisan optimize"
docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" php artisan optimize

echo "[6/6] Health check $HEALTH_URL"
for i in $(seq 1 10); do
  if curl -fsS --max-time 5 "$HEALTH_URL" >/dev/null 2>&1; then
    echo "Health check OK (percobaan $i)"
    echo "[deploy] SELESAI $ENVIRONMENT commit $COMMIT"
    exit 0
  fi
  echo "health check belum siap ($i/10)"
  sleep 3
done

echo "Health check gagal setelah 10 percobaan"
exit 1
