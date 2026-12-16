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
```

## Deploy manual

```bash
sudo -u deploy /opt/angkasabooth-deploy/deploy.sh staging
sudo -u deploy /opt/angkasabooth-deploy/deploy.sh production
```

`deploy.sh` butuh `git fetch` sebagai user `deploy` (alias SSH `github-angkasa`
didefinisikan di `/home/deploy/.ssh/config`) — jalankan sebagai `deploy`, bukan `root`,
agar alias tersebut resolve.
