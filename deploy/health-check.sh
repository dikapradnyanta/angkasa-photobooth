#!/usr/bin/env bash
# Health check harian: API, disk, memori, container Docker.
# Dipanggil timer systemd (angkasabooth-health.timer).
set -u

LOG="/var/log/angkasabooth-health.log"
STATUS=0

say() { echo "[$(date -u +%FT%TZ)] $*" | tee -a "$LOG"; }

for name in staging-api production-api; do
  case "$name" in
    staging-api) url="https://staging-api.angkasa.digital/api/health" ;;
    production-api) url="https://api.angkasa.digital/api/health" ;;
  esac
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$url" || echo 000)"
  if [ "$code" = "200" ]; then
    say "OK   $name ($url)"
  else
    say "FAIL $name ($url) http=$code"
    STATUS=1
  fi
done

disk_pct="$(df --output=pcent / | tail -1 | tr -dc '0-9')"
if [ "${disk_pct:-0}" -ge 90 ]; then
  say "FAIL disk / terpakai ${disk_pct}%"
  STATUS=1
else
  say "OK   disk / terpakai ${disk_pct}%"
fi

mem_avail="$(awk '/MemAvailable/ {print int($2/1024)}' /proc/meminfo)"
say "OK   memori tersedia ${mem_avail} MiB"

for c in angkasabooth_nginx_staging angkasabooth_app_staging angkasabooth_app_production; do
  state="$(docker inspect -f '{{.State.Status}}' "$c" 2>/dev/null || echo missing)"
  if [ "$state" = "running" ]; then
    say "OK   container $c ($state)"
  else
    say "FAIL container $c ($state)"
    STATUS=1
  fi
done

exit $STATUS
