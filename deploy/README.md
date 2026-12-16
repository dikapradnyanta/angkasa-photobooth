# Infra Deploy AngkasaBooth

Versi-controlled dari isi server (sebelumnya hanya ada di `/opt/angkasabooth-deploy`
dan `/home/deploy` di VPS, jadi perubahan tidak pernah ter-review).

| File | Pasang ke | Fungsi |
|------|-----------|--------|
| `deploy.sh` | `/opt/angkasabooth-deploy/deploy.sh` | Menjalankan deploy backend (build image → restart container → `artisan optimize` → health check) |
| `deploy_agent.py` | `/opt/angkasabooth-deploy/deploy_agent.py` | Agent HTTP yang memicu deploy (dipakai bot Telegram) |
| `angkasabooth-deploy.service` | `/etc/systemd/system/angkasabooth-deploy.service` | Unit systemd yang menjalankan agent |
| `angkasabooth-deploy.env.example` | `/etc/angkasabooth-deploy.env` (isi manual, jangan di-commit) | Konfigurasi agent + deploy.sh |
| `docker-compose.staging.yml` | `/home/deploy/docker-compose.staging.yml` | Compose untuk container staging (build context = `/home/deploy/builds/staging/backend`) |
| `docker-compose.production.yml` | `/home/deploy/docker-compose.production.yml` | Compose untuk container production |
| `backup-mongodb.sh` | `/opt/angkasabooth-deploy/backup-mongodb.sh` | Dump MongoDB Atlas staging + produksi ke `/home/deploy/backups` (retensi 14 hari) |
| `health-check.sh` | `/opt/angkasabooth-deploy/health-check.sh` | Cek API, disk, memori, container → `/var/log/angkasabooth-health.log` |
| `angkasabooth-backup.timer` / `.service` | `/etc/systemd/system/` | Timer harian backup (02:30 UTC) |
| `angkasabooth-health.timer` / `.service` | `/etc/systemd/system/` | Timer harian health check (03:15 UTC) |

##pasang di VPS

```bash
# 1. salin file dari repo (checkout di /home/deploy/angkasa-photobooth)
sudo install -m 0755 deploy/deploy.sh deploy/deploy_agent.py /opt/angkasabooth-deploy/
sudo install -m 0644 deploy/angkasabooth-deploy.service /etc/systemd/system/
sudo install -m 0644 deploy/docker-compose.staging.yml deploy/docker-compose.production.yml /home/deploy/

# 2. env (sekali saja; nilai asli tidak ada di repo)
sudo install -m 0600 deploy/angkasabooth-deploy.env.example /etc/angkasabooth-deploy.env
sudo nano /etc/angkasabooth-deploy.env   # isi DEPLOY_TOKEN, dsb.

# 3. jalankan ulang agent
sudo systemctl daemon-reload
sudo systemctl restart angkasabooth-deploy
sudo systemctl enable --now angkasabooth-backup.timer angkasabooth-health.timer
```

Folder backup MongoDB dimiliki uid `999` (user `mongodb` di image mongo) karena
`mongodump` di dalam container berjalan sebagai user tersebut. User `deploy`
perlu masuk grup itu agar bisa membaca arsip:

```bash
sudo usermod -aG 999 deploy
```

## Deploy manual

```bash
sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; \
  /opt/angkasabooth-deploy/deploy.sh staging'
sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; \
  /opt/angkasabooth-deploy/deploy.sh production'
```

`deploy.sh` butuh `git fetch` sebagai user `deploy` (alias SSH `github-angkasa`
didefinisikan di `/home/deploy/.ssh/config`) — jalankan sebagai `deploy`, bukan `root`,
agar alias tersebut resolve.

`deploy.sh` juga membaca konfigurasi dari *environment* (`REPO_DIR`, `BRANCH_*`,
`HEALTH_URL_*`, `COMPOSE_FILE_*`). File `/etc/angkasabooth-deploy.env` biasanya
di-`export` oleh systemd saat agent berjalan; kalau dijalankan manual, file itu
wajib di-load (`set -a; . /etc/angkasabooth-deploy.env; set +a`) atau script berhenti
dengan `REPO_DIR: REPO_DIR belum diisi`.

> ⚠️ Pastikan `BRANCH_PRODUCTION=main` di `/etc/angkasabooth-deploy.env`. Kalau
> nilainya `staging`, deploy production memakai isi branch `staging`.
