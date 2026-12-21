# 🧪 Environment: Staging

## Tujuan
Environment integrasi untuk QA dan PM testing sebelum rilis ke production.

## URL
- **Backend API:** `https://staging-api.angkasa.digital`
- **Booth App:** `https://staging-photobooth.angkasa.digital`
- **Dashboard:** `https://staging-dashboard.angkasa.digital`
- **Decoration Client:** `https://staging-deco.angkasa.digital`

## Bagaimana Staging Bekerja

```
Developer: feature/xxx → PR → staging
                                  ↓
                          GitHub Actions CI
                          (lint + test + build)
                                  ↓ (jika hijau)
              ┌───────────────────┴───────────────────┐
              ↓                                       ↓
   Frontend (Vercel)                    Backend (VPS, Docker)
   auto-deploy saat push                deploy.sh staging (manual/agent)
   booth · decoration · dashboard       image + restart container
              ↓                                       ↓
              └───────────────→ PM / QA test di staging
                                            ↓ (jika approved)
                                    PR dari staging → main
```

> Frontend di-host di **Vercel** (build otomatis dari push ke branch `staging`).
> Backend di-host di **VPS** dan **tidak** di-deploy otomatis oleh CI — harus
> `deploy.sh staging` (manual atau lewat deploy agent Telegram).
> Detail lengkap: [`docs/deploy/DEPLOY-ULANG-STAGING-PROD.md`](../deploy/DEPLOY-ULANG-STAGING-PROD.md).

## Akses Server

| Item | Nilai |
|------|-------|
| Host | `217.216.146.14` |
| Port SSH | `20335` |
| User | `deploy` (sudo penuh, password + key) · `root` hanya publickey |
| Deploy script | `/opt/angkasabooth-deploy/deploy.sh` |
| Konfigurasi | `/etc/angkasabooth-deploy.env` (owner `root:deploy`, jangan di-commit) |
| Log deploy | `/var/log/angkasabooth-deploy.log` · `/var/log/angkasabooth-health.log` |

## Variabel Environment (Disimpan di GitHub Secrets)

| Secret | Deskripsi |
|--------|-----------|
| `STAGING_HOST` | IP/domain server staging |
| `STAGING_USER` | SSH username |
| `STAGING_SSH_KEY` | SSH private key |
| `STAGING_API_URL` | URL backend staging |
| `MONGODB_URI_STAGING` | Connection string MongoDB staging |
| `CLOUDINARY_*` | Credentials Cloudinary staging |
| `MIDTRANS_*` | Midtrans sandbox keys |

## Checklist PM sebelum Approve Merge ke Main

- [ ] Semua CI hijau di GitHub Actions
- [ ] Semua Acceptance Criteria di Notion task tercentang
- [ ] Testing manual di staging environment
- [ ] Tidak ada error di Cloudflare / server logs
- [ ] Performa tidak turun signifikan
