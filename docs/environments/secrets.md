# 🔐 Manajemen Secret — AngkasaBooth

> Panduan lengkap untuk mengelola environment variables dan secrets
> di setiap environment (local, staging, production).

---

## ⚠️ Aturan Utama

1. **JANGAN PERNAH** commit file `.env`, `.env.local`, atau file berisi secret ke Git
2. `.env.example` dan `.env.ci` **BOLEH** di-commit — berisi placeholder, bukan nilai asli
3. Secrets production/staging **WAJIB** disimpan di **GitHub Secrets**, bukan di file

---

## 📁 File Environment

| File | Di-commit? | Tujuan |
|------|-----------|--------|
| `.env.example` | ✅ Ya | Template untuk developer baru |
| `.env.ci` | ✅ Ya | Digunakan GitHub Actions (nilai dummy) |
| `.env` | ❌ Tidak | Local development (di-gitignore) |
| `.env.staging` | ❌ Tidak | Tidak digunakan — pakai GitHub Secrets |

---

## 🖥️ Local Development Setup

### 1. Salin template
```bash
cd backend
cp .env.example .env
php artisan key:generate
```

### 2. Isi nilai di `.env`

#### MongoDB Atlas
1. Login ke [MongoDB Atlas](https://cloud.mongodb.com)
2. Pilih cluster `angkasabooth-dev`
3. Klik **Connect** → **Drivers** → pilih PHP
4. Salin connection string dan ganti `<password>` dengan password user Anda

```env
MONGODB_URI=mongodb+srv://angkasabooth_dev:YOUR_PASS@cluster0.xxxxx.mongodb.net/?retryWrites=true&w=majority&appName=AngkasaBooth
MONGODB_DATABASE=angkasabooth_dev
```

#### Cloudinary
1. Login ke [Cloudinary Console](https://console.cloudinary.com)
2. Salin dari **Dashboard** → API Keys

```env
CLOUDINARY_CLOUD_NAME=your_cloud_name
CLOUDINARY_API_KEY=123456789012345
CLOUDINARY_API_SECRET=abcdefghijklmnopqrstuvwxyz
CLOUDINARY_URL=cloudinary://123456789012345:abcdefghijklmnopqrstuvwxyz@your_cloud_name
```

#### Midtrans (Sandbox)
1. Login ke [Midtrans Sandbox Dashboard](https://dashboard.sandbox.midtrans.com)
2. **Settings** → **Access Keys**

```env
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxx
MIDTRANS_IS_PRODUCTION=false
```

---

## 🚀 GitHub Actions (CI)

CI menggunakan `.env.ci` yang sudah ada di repo (nilai dummy).  
**Tidak perlu** setup GitHub Secrets untuk CI murni (lint + unit test).

MongoDB di CI berjalan sebagai **container service lokal** (bukan Atlas), sehingga tidak butuh kredensial.

---

## 🧪 Staging Secrets (GitHub Secrets)

Setelah repository dibuat/dimiliki oleh admin, tambahkan secrets berikut di:
**GitHub Repo → Settings → Secrets and variables → Actions → Repository secrets**

| Secret Name | Contoh Nilai | Keterangan |
|------------|-------------|------------|
| `STAGING_HOST` | `123.45.67.89` | IP server staging |
| `STAGING_USER` | `ubuntu` | SSH user |
| `STAGING_SSH_KEY` | `-----BEGIN OPENSSH...` | SSH private key |
| `MONGODB_URI_STAGING` | `mongodb+srv://...` | Atlas URI cluster staging |
| `CLOUDINARY_CLOUD_NAME` | `angkasabooth` | Cloudinary cloud |
| `CLOUDINARY_API_KEY` | `123456789` | Cloudinary API key |
| `CLOUDINARY_API_SECRET` | `abcxyz...` | Cloudinary API secret |
| `MIDTRANS_SERVER_KEY` | `SB-Mid-server-...` | Midtrans server key |
| `MIDTRANS_CLIENT_KEY` | `SB-Mid-client-...` | Midtrans client key |
| `APP_KEY_STAGING` | `base64:xxxxx=` | Laravel app key staging |

### Cara generate `APP_KEY_STAGING`:
```bash
php artisan key:generate --show
# Salin output ke GitHub Secret
```

---

## 🖥️ Secret di VPS (bukan GitHub Secrets)

Konfigurasi deploy agent & `deploy.sh` ada di server, **tidak** di GitHub Secrets
dan **tidak** di-commit:

| File | Isi | Akses |
|------|-----|--------|
| `/etc/angkasabooth-deploy.env` | `DEPLOY_TOKEN`, `ALLOWED_CHAT_IDS`, `BRANCH_*`, `HEALTH_URL_*`, `COMPOSE_FILE_*`, `REPO_DIR` | `root:deploy` mode `640` |
| `/home/deploy/angkasa-photobooth/backend/.env` | `APP_KEY`, `MONGODB_URI`, `CLOUDINARY_*`, `MIDTRANS_*` | deploy |
| `/home/deploy/angkasa-photobooth/backend/.env.production` | sama, untuk production | deploy |
| `/opt/angkasabooth-deploy/deploy.sh` | script deploy (root, mode `755`) | root |

Contoh memuat nilainya (sebagai user `deploy`):

```bash
sudo grep -E 'BRANCH|HEALTH_URL' /etc/angkasabooth-deploy.env
```

> `DEPLOY_TOKEN` Minimal 32 karakter dan **jangan** pernah ditulis ke dokumen,
> issue, atau commit. Rotate: `openssl rand -hex 32` lalu update file env +
> `systemctl restart angkasabooth-deploy.service`.

> **`BRANCH_PRODUCTION` harus `main`.** Kalau nilainya `staging`, deploy
> production memakai isi branch staging.

---

## 🔑 MongoDB Atlas — Setup Database User

### User dev (local):
- Username: `angkasabooth_dev`
- Database: `angkasabooth_dev`
- Role: `readWrite` pada database `angkasabooth_dev`
- IP Whitelist: `0.0.0.0/0` (development) → ubah ke IP spesifik di staging/prod

### User staging:
- Username: `angkasabooth_staging`
- Database: `angkasabooth_staging`
- Role: `readWrite` pada database `angkasabooth_staging`
- IP Whitelist: IP server staging saja

---

## 🔄 Cara Rotate Secret

Jika secret bocor atau perlu diperbarui:

1. **Buat secret baru** di provider (MongoDB Atlas, Cloudinary, dll.)
2. **Update GitHub Secret** dengan nilai baru
3. **Update `.env` lokal** masing-masing developer
4. **Restart** container/service yang terpengaruh
5. **Revoke** secret lama di provider
