# 🌐 Environment: Production

## Tujuan
Environment live yang digunakan end user. Auto-deploy setiap merge ke branch `main`.

> ⚠️ **PENTING:** Tidak ada deployment manual ke production. Semua harus melalui CI/CD dari `staging` → PR → `main`.

## URL
- **Backend API:** `https://api.angkasa.digital`
- **Booth App:** `https://photobooth.angkasa.digital`
- **Dashboard:** `https://dashboard.angkasa.digital`
- **Decoration Client:** `https://deco.angkasa.digital`

## Stack Infrastruktur (Aktual)

| Komponen | Layanan |
|----------|---------|
| Backend | VPS Ubuntu (Docker + Nginx + PHP 8.4-FPM), domain `api.angkasa.digital` |
| Frontend | Vercel (static hosting), domain `*-angkasa.digital` |
| Database | MongoDB Atlas |
| Storage | Cloudinary |
| SSL | Let's Encrypt via Certbot |
| Deploy backend | `deploy/deploy.sh` (image Docker → restart container → `artisan optimize` → health check) |

## Variabel Environment Production

Semua disimpan sebagai **GitHub Secrets** dan **tidak pernah** ditulis di kode atau file `.env` yang di-commit.

| Secret | Deskripsi |
|--------|-----------|
| `PROD_HOST` | IP server production |
| `PROD_SSH_KEY` | SSH key deployment |
| `MONGODB_URI_PROD` | Production Atlas connection string |
| `APP_KEY_PROD` | Laravel app key production |
| `CLOUDINARY_*_PROD` | Production Cloudinary credentials |
| `MIDTRANS_*_PROD` | Midtrans production keys |

## Rollback Procedure

Production dijalankan sebagai container Docker (`angkasabooth_app_production`), bukan
PHP-FPM host. Cara rollback yang aman: **deploy ulang commit sebelumnya**.

```bash
# 1. Lihat commit yang sedang berjalan
ssh -p 20335 deploy@217.216.146.14 \
  "git -C /home/deploy/angkasa-photobooth log --oneline -5 origin/main"

# 2. Pastikan BRANCH_PRODUCTION=main di /etc/angkasabooth-deploy.env
#    (kalau masih staging, production ikut deploy isi staging)

# 3. Deploy ulang commit yang benar
ssh -p 20335 deploy@217.216.146.14 \
  "sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; \
     /opt/angkasabooth-deploy/deploy.sh production'"
```

Alternatif (disarankan): revert di GitHub — `git revert <commit>` → PR ke `main` →
merge. Setelah merge, jalankan deploy production di atas.

Cek cepat tanpa deploy:

```bash
docker logs angkasabooth_app_production --tail 100
curl -s https://api.angkasa.digital/api/health
```

> Kalau ada migrasi database baru, `deploy.sh` tidak menjalankan `artisan migrate`
> otomatis — jalankan manual di dalam container:
> `docker exec -it angkasabooth_app_production php artisan migrate --force`.

## Monitoring

- Deploy log: `/var/log/angkasabooth-deploy.log`
- Health log: `/var/log/angkasabooth-health.log` (timer systemd harian)
- Container: `docker logs angkasabooth_app_production --tail 100`
- Laravel logs: `docker exec angkasabooth_app_production tail -100 storage/logs/laravel.log`
- Health endpoint: `curl -s https://api.angkasa.digital/api/health`
