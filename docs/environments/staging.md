# 🧪 Environment: Staging

## Tujuan
Environment integrasi untuk QA dan PM testing sebelum rilis ke production. Auto-deploy setiap merge ke branch `staging`.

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
                          Auto-deploy ke server staging
                                  ↓
                          PM / QA lakukan testing
                                  ↓ (jika approved)
                          PR dari staging → main
```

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
