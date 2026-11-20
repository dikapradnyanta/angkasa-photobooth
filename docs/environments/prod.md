# 🌐 Environment: Production

## Tujuan
Environment live yang digunakan end user. Auto-deploy setiap merge ke branch `main`.

> ⚠️ **PENTING:** Tidak ada deployment manual ke production. Semua harus melalui CI/CD dari `staging` → PR → `main`.

## URL
- **Backend API:** `https://api.angkasa.digital`
- **Booth App:** `https://photobooth.angkasa.digital`
- **Dashboard:** `https://dashboard.angkasa.digital`
- **Decoration Client:** `https://deco.angkasa.digital`

## Stack Infrastruktur (Rencana)

| Komponen | Layanan |
|----------|---------|
| Backend | VPS Ubuntu 22.04 + Nginx + PHP 8.3-FPM |
| Frontend | Vercel / Netlify (static hosting) |
| Database | MongoDB Atlas (M10 Cluster) |
| Storage | Cloudinary (plan berbayar) |
| SSL | Let's Encrypt via Certbot |
| CDN | Cloudflare |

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

Jika deployment production bermasalah:
```bash
# Di server production
cd /var/www/angkasabooth/backend
git log --oneline -5    # Lihat commit terakhir
git revert HEAD         # Revert commit terakhir
php artisan migrate:rollback --step=1  # Jika ada migrasi baru
php artisan optimize
sudo systemctl restart php8.3-fpm
```

Atau via GitHub: buat PR dari commit sebelumnya ke `main`.

## Monitoring

- Server logs: `/var/log/nginx/angkasabooth-error.log`
- Laravel logs: `backend/storage/logs/laravel.log`
- Uptime monitoring: UptimeRobot (ping setiap 5 menit)
