# 🔁 Panduan Deploy Ulang Staging & Production

Dokumen ini menjelaskan cara **mendploy ulang** (re-deploy) aplikasi AngkasaBooth ke
environment **staging** dan **production** — dipakai setelah PR di-merge, atau saat
perlu mem-push ulang karena build di server masih versi lama.

> Untuk installasi VPS dari nol, lihat [`deploy/README.md`](../../deploy/README.md).

---

## 0. Ringkasan: Yang Perlu Deploy Apa?

| Komponen | Host | Cara deploy | Perlu rebuild saat perubahan frontend? |
|----------|------|-------------|--------------------------------------|
| Backend API (Laravel/PHP-FPM) | VPS `217.216.146.14` (port SSH `20335`) | `deploy/deploy.sh` (Docker image) | ❌ tidak |
| Booth Web App | Vercel | Auto-deploy dari push ke `staging` / `main` | ✅ ya |
| Decoration Client (PWA) | Vercel | Auto-deploy dari push ke `staging` / `main` | ✅ ya |
| Admin Dashboard | Vercel | Auto-deploy dari push ke `staging` / `main` | ✅ ya |

**Penting:** yang di-build di VPS hanya **backend**. Frontend (booth / decoration /
dashboard) di-host di **Vercel** dan di-build otomatis oleh Vercel setiap kali ada push
ke branch `staging` atau `main` (setting `deploymentEnabled` di `frontend/*/vercel.json`).
Jadi **perubahan frontend tidak butuh build di VPS** — cukup merge ke branch yang
tepat, lalu Vercel yang menangani build-nya.

Cek domain mana yang dilayani siapa:

```bash
# Frontend → Vercel
dig +short deco.angkasa.digital            # cname.vercel-dns.com
dig +short staging-deco.angkasa.digital    # cname.vercel-dns.com

# Backend → VPS
dig +short api.angkasa.digital             # 217.216.146.14
dig +short staging-api.angkasa.digital     # 217.216.146.14
```

---

## 1. Prasyarat

| Kebutuhan | Detail |
|-----------|--------|
| Akses repo | `git push` ke `dikapradnyanta/angkasa-photobooth` |
| Akses GitHub | `gh` CLI sudah login (`gh auth status`) |
| Akses VPS | SSH ke `deploy@217.216.146.14 -p 20335` (user `deploy` accepts password **dan** key `~/.ssh/angkasabooth_vps`; `root` hanya boleh publickey) |
| Akses Vercel | Login ke dashboard Vercel (project `decoration`, `booth`, `dashboard`) |
| Node.js | v20 (versi yang dipakai CI) |

---

## 2. Decision Tree: Kapan Deploy Apa?

```
Ada perubahan di frontend/ (booth, decoration, dashboard)?
├─ YA → merge PR ke `staging`  → Vercel auto-build staging
│        → QA/PM test di staging-deco.angkasa.digital
│        → merge `staging` → `main` → Vercel auto-build production
└─ TIDAK (cuma backend) → merge PR ke `staging`
                           → jalankan deploy.sh staging di VPS
                           → merge `staging` → `main`
                           → jalankan deploy.sh production di VPS
```

> **Production tidak boleh di-deploy manual.** Selalu lewat PR `staging` → `main`
> (lihat `docs/environments/prod.md`).

---

## 3. Deploy Frontend (Vercel) — Staging & Production

### 3.1 Merge PR ke `staging`

```bash
# Dari repo lokal
git checkout staging
git pull origin staging
git push origin staging          # atau merge PR di GitHub UI
```

Vercel otomatis membangun ulang begitu push diterima. Cephalamanity URL deploy
di dashboard Vercel project terkait, atau cek header response:

```bash
curl -sI https://staging-deco.angkasa.digital/ | grep -i "x-vercel-id"
```

### 3.2 Merge `staging` → `main` (untuk production)

```bash
gh pr create --base main --head staging \
  --title "chore(release): merge staging ke main" \
  --body "Rilis staging ke production."
```

Atau lewat GitHub UI: branch `staging` → **Compare & pull request** → base `main`.

### 3.3 Verifikasi Frontend

```bash
# 1. Bundle baru sudah ter-serve (hash berubah)?
curl -s https://deco.angkasa.digital/ | grep -o 'assets/index-[^"]*\.js'

# 2. Manifest PWA ada (khusus decoration)?
curl -s https://deco.angkasa.digital/manifest.webmanifest | head -5

# 3. Service worker ter-serve?
curl -sI https://deco.angkasa.digital/sw.js | head -1

# 4. Halaman 404 (SPA fallback) harus mengembalikan HTML, bukan 404)?
curl -s -o /dev/null -w "%{http_code}\n" https://deco.angkasa.digital/halaman-ngawur
```

### 3.4 Penting: Cache Service Worker Menghalangi Update

`frontend/decoration/public/sw.js` memakai **cache offline**. Service worker versi lama yang
masih aktif di perangkat pengguna bisa membuat versi baru tidak langsung tampil.

Cara memaksa update di perangkat QA:

1. DevTools → Application → Service Workers → **Unregister**.
2. DevTools → Application → Cache Storage → hapus cache `angkasabooth-shell-*` dan
   `angkasabooth-runtime-*`.
3. Hard reload (`Ctrl+Shift+R`).

Versioning asset dilakukan lewat `VERSION = 'v1'` di `sw.js`. **Naikkan `VERSION`
ke `v2`, `v3`, … setiap kali bundle berubah besar**, supaya cache lama otomatis dibuang
(handler `activate` menghapus semua cache yang namanya tidak cocok).

---

## 4. Deploy Backend ke VPS (Docker)

### 4.1 Proses yang terjadi di `deploy.sh`

`deploy.sh <staging|production>` menjalankan 6 langkah:

1. `git fetch` branch (`staging` / `main`) dari `origin`.
2. Extract folder `backend/` dari commit tersebut ke `/home/deploy/builds/<env>/backend`
   (`.env` dan `storage/` di environment **tidak** ditimpa).
3. `docker compose build app` (image `angkasabooth-photobooth-app:<env>`).
4. `docker compose up -d --no-deps app` (restart container).
5. `php artisan optimize` (cache config/route/view).
6. Health check ke `HEALTH_URL` — 10 percobaan, jeda 3 detik.

Yang **tidak** disentuh: `frontend/`, `docs/`, `deploy/` selain script yang dipakai.

### 4.2 Deploy manual staging (dari VPS)

```bash
ssh -p 20335 deploy@217.216.146.14
# WAJIB sebagai user `deploy` — alias SSH `github-angkasa` ada di
# /home/deploy/.ssh/config dan hanya resolve untuk user tersebut.
sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; \
  /opt/angkasabooth-deploy/deploy.sh staging'
```

> **Penting:** `deploy.sh` membaca konfigurasi dari *environment* (`REPO_DIR`,
> `BRANCH_*`, `HEALTH_URL_*`, `COMPOSE_FILE_*`). File `/etc/angkasabooth-deploy.env`
> hanya di-`export` oleh systemd saat agent berjalan. Kalau dijalankan manual
> tanpa memuat file itu, script gagal di baris pertama:
> `REPO_DIR: REPO_DIR belum diisi`. Jadi **wajib** `set -a; . /etc/angkasabooth-deploy.env; set +a`.

Contoh output sukses:

```
[1/6] Fetch branch staging
BRANCH=staging
COMMIT=25fe7bf
[2/6] Ekstrak backend/ commit 25fe7bf
[3/6] Build image app
[4/6] Restart container app
[5/6] php artisan optimize
[6/6] Health check https://staging-api.angkasa.digital/api/health
Health check OK (percobaan 1)
[deploy] SELESAI staging commit 25fe7bf
```

### 4.3 Deploy manual production (dari VPS)

```bash
ssh -p 20335 deploy@217.216.146.14
sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; \
  /opt/angkasabooth-deploy/deploy.sh production'
```

> Production memakai `BRANCH_PRODUCTION`. **Pastikan nilainya `main`**
> di `/etc/angkasabooth-deploy.env` — kalau masih `staging`, production akan ikut
> deploy isi staging.
>
> ⚠️ **Kondisi server saat ini: `BRANCH_PRODUCTION=staging`.** Kalau production
> di-deploy sebelum nilainya diubah ke `main`, container production akan memakai
> build dari branch `staging`. Perbaiki dulu:
>
> ```bash
> sudo sed -i 's/^BRANCH_PRODUCTION=.*/BRANCH_PRODUCTION=main/' /etc/angkasabooth-deploy.env
> sudo systemctl restart angkasabooth-deploy.service
> ```

### 4.4 Deploy via Telegram Bot (Deploy Agent)

Ada agent HTTP di VPS (`deploy/deploy_agent.py`, port internal `9100`) yang dipakai
bot Telegram untuk memicu deploy:

```bash
curl -X POST http://127.0.0.1:9100/deploy-hook \
  -H "X-Deploy-Token: <DEPLOY_TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{"environment":"staging"}'
```

Status:

```bash
curl -s http://127.0.0.1:9100/deploy-hook/status/latest \
  -H "X-Deploy-Token: <DEPLOY_TOKEN>"
```

Batasan: 1 deploy / 2 menit, timeout 15 menit, token wajib cocok dengan
`DEPLOY_TOKEN` di `/etc/angkasabooth-deploy.env`.

### 4.5 Verifikasi Backend

```bash
# Dari laptop
curl -s https://staging-api.angkasa.digital/api/health
curl -s https://api.angkasa.digital/api/health

# Dari VPS
docker ps --format '{{.Names}}\t{{.Status}}'
# harus ada: angkasabooth_app_staging, angkasabooth_app_production, angkasabooth_nginx_staging

tail -n 50 /var/log/angkasabooth-deploy.log
tail -n 50 /var/log/angkasabooth-health.log
```

---

## 5. Deploy Manual Frontend (bila Vercel tidak auto-deploy)

Kalau auto-deploy Vercel mati (mis. project ter-unlink dari repo), build manual:

```bash
git clone https://github.com/dikapradnyanta/angkasa-photobooth.git
cd angkasabooth/frontend/decoration

# salin env sesuai environment tujuan
cp .env.example .env.production   # isi VITE_API_URL dll (lihat docs/environments/secrets.md)
npm ci
npm run build                    # output ke dist/

# upload ke hosting statis / server yang menyajikan domain frontend
```
Variabel env per app (lihat `frontend/*/.env.example`):

| App | Env |
|-----|-----|
| `frontend/booth` | `VITE_API_URL`, `VITE_DASHBOARD_URL`, `VITE_DECORATION_URL` |
| `frontend/decoration` | `VITE_API_URL`, `VITE_BOOTH_URL`, `VITE_DASHBOARD_URL`, `VITE_DECORATION_URL` |
| `frontend/dashboard` | `VITE_API_URL`, `VITE_BOOTH_URL`, `VITE_DECORATION_URL` |

> Domain frontend memakai subdomain `staging-` (contoh `staging-deco.angkasa.digital`).
> `frontend/shared/src/config/urls.js` memilih env otomatis dari hostname
> (`staging-*` → staging, selain itu → production, `localhost` → lokal).

---

## 6. Ringkasan Perintah (Copy-Paste)

### Frontend → staging

```bash
git checkout staging && git pull origin staging && git push origin staging
# tunggu Vercel build, lalu:
curl -sI https://staging-deco.angkasa.digital/ | grep -i x-vercel-id
```

### Backend → staging

```bash
ssh -p 20335 deploy@217.216.146.14 \
  "sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; /opt/angkasabooth-deploy/deploy.sh staging'"
```

### Release staging → production

```bash
gh pr create --base main --head staging --title "chore(release): merge staging ke main"
# setelah merge:
curl -s https://deco.angkasa.digital/ | grep -o 'assets/index-[^"]*\.js'
```

### Backend → production

```bash
ssh -p 20335 deploy@217.216.146.14 \
  "sudo -u deploy -H bash -c 'set -a; . /etc/angkasabooth-deploy.env; set +a; /opt/angkasabooth-deploy/deploy.sh production'"
```

---

## 7. Troubleshooting

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| Frontend masih versi lama setelah merge | Vercel belum selesai build / cache | cek `x-vercel-id` berubah; redeploy manual dari dashboard Vercel |
| Client PWA masih tampil UI lama | Service worker masih pakai cache lama | unregister SW + hapus Cache Storage di DevTools; naikkan `VERSION` di `sw.js` |
| `deploy.sh` gagal di `git fetch` | Dijalankan sebagai `root` (alias `github-angkasa` tidak resolve) | jalankan sebagai `deploy` |
| `deploy.sh` keluar: `REPO_DIR: REPO_DIR belum diisi` | Env dari `/etc/angkasabooth-deploy.env` tidak di-load (systemd yang biasanya meng-export) | bungkus: `set -a; . /etc/angkasabooth-deploy.env; set +a;` |
| `deploy.sh` exit 3 "deploy lain sedang berjalan" | Lock file `/var/lock/angkasabooth-deploy.lock` masih dipegang | tunggu job sebelumnya selesai |
| Health check gagal 10x | Container belum siap / env salah | `docker logs angkasabooth_app_staging`; cek `.env` di `/home/deploy/angkasabooth-photobooth/backend/` |
| Production ikut deploy isi staging | `BRANCH_PRODUCTION=staging` di env | ubah ke `main` di `/etc/angkasabooth-deploy.env`, restart agent |
| SSH `Permission denied (publickey)` | Login `root` hanya boleh publickey (`Match User root` di `sshd_config.d/angkasabooth-hardening.conf`) | pakai user `deploy` (password + key) atau key untuk root |
| `404` saat buka `/editor?share_token=…` | SPA fallback nginx/Vercel tidak rewrite | pastikan rewrite `/(.*) → /index.html` (lihat `frontend/*/vercel.json`) |

---

## 8. Checklist Sebelum Deploy

- [ ] PR sudah di-merge ke `staging`, CI (lint + test + build) hijau
- [ ] Migration baru (kalau ada) sudah di-review
- [ ] `deploy/`/`docs/` tidak ikut ter-deploy ke production tanpa perlu
- [ ] Untuk production: PR `staging` → `main` sudah di-review oleh minimal 1 orang
- [ ] Secret tidak bocor ke log/terminal (`deploy.log` sudah di-scrub oleh agent)
- [ ] Setelah deploy: `/api/health` 200 + halaman frontend termuat
- [ ] Untuk decoration: SW ter-update (naikkan `VERSION` di `sw.js` bila perlu)
