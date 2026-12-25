# 🚀 AngkasaBooth

> Aplikasi photobooth multiplatform: Booth Web App, Decoration Client, dan Admin Dashboard.

[![CI Backend](https://github.com/dikapradnyanta/angkasa-photobooth/actions/workflows/ci-backend.yml/badge.svg)](https://github.com/dikapradnyanta/angkasa-photobooth/actions/workflows/ci-backend.yml)
[![CI Frontend](https://github.com/dikapradnyanta/angkasa-photobooth/actions/workflows/ci-frontend.yml/badge.svg)](https://github.com/dikapradnyanta/angkasa-photobooth/actions/workflows/ci-frontend.yml)

---

## 📦 Tiga Produk

| Produk | Stack | Deskripsi |
|--------|-------|-----------|
| **Booth Web App** | Vue.js 3 | Mode kiosk operator; kamera live, ambil foto, upload Cloudinary |
| **Decoration Client** | Vue.js PWA | QR-code access pengunjung; tambah stiker & teks ke foto |
| **Admin Dashboard** | Vue.js 3 | Statistik, pendapatan, manajemen preset & aset |

## 🛠️ Stack Teknologi

| Layer | Teknologi |
|-------|-----------|
| Frontend | Vue.js 3 (Composition API) + Vite + Pinia |
| Backend | Laravel 11 + Sanctum |
| Database | MongoDB Atlas (via mongodb/laravel-mongodb) |
| Storage | Cloudinary |
| Payment | Midtrans QRIS (sandbox) |
| Realtime | Laravel Reverb (WebSocket) |

## 🗂️ Struktur Repo

```
angkasabooth/
├── backend/                  # Laravel 11 API
├── frontend/
│   ├── booth/                # Booth Web App (Vue.js)
│   ├── decoration/           # Decoration Client (Vue.js PWA)
│   └── dashboard/            # Admin Dashboard (Vue.js)
├── .github/
│   ├── workflows/            # GitHub Actions CI/CD
│   └── PULL_REQUEST_TEMPLATE.md
├── .agents/                  # Konteks AI & workflow skills
│   ├── rules/
│   └── skills/
└── docs/
    └── environments/         # Panduan env dev/staging/prod
```

## 🔀 Git Flow

```
main          ← production, protected (merge via PR + CI hijau)
  └── staging ← QA & integration testing (auto-deploy)
        ├── feature/*   ← fitur baru
        ├── fix/*       ← bugfix
        └── chore/*     ← setup, refactor, docs
```

> ⚠️ **Wajib:** Tidak ada commit langsung ke `main` atau `staging`.
> Semua perubahan harus melalui Pull Request dengan CI hijau dan review.

## 🚀 Quick Start (Development)

Proyek ini mendukung dua cara menjalankan backend: **via Docker (Direkomendasikan)** agar seragam tanpa setup PHP/ekstensi manual, atau **manual via CLI host**.

---

### A. Menjalankan Backend via Docker (Rekomendasi)

Docker memastikan environment lokal identik dengan server produksi/staging (PHP 8.4, ekstensi MongoDB, Xdebug, Nginx). Anda tidak perlu menginstal PHP atau Composer di komputer host.

#### 1. Setup Awal (Pertama kali)
```bash
# Otomatis build container, siapkan .env, start service, dan generate APP_KEY
./dev.sh setup
```

#### 2. Menjalankan & Menghentikan Service
```bash
# Start container di background (PHP-FPM + Nginx)
./dev.sh up
# Backend berjalan di: http://localhost:8000
# Health check:       http://localhost:8000/api/health

# Cek status container
docker compose ps

# Lihat log container realtime
./dev.sh logs
./dev.sh logs-app

# Hentikan semua container
./dev.sh down
```

#### 3. Perintah Artisan & Composer di Dalam Docker
Gunakan helper `./dev.sh` untuk mengeksekusi perintah di dalam container tanpa perlu SSH/masuk manual:
```bash
# Jalankan migrasi
./dev.sh artisan migrate

# Buka Laravel Tinker
./dev.sh tinker

# Install package Composer baru
./dev.sh composer require <nama-package>

# Jalankan pengujian & linter
./dev.sh test
./dev.sh test-coverage
./dev.sh pint

# Masuk ke shell container
./dev.sh shell
```

---

### B. Menjalankan Frontend (Vue.js 3)

Buka terminal terpisah untuk masing-masing aplikasi frontend yang ingin dijalankan:

```bash
# 1. Booth Web App (Kiosk Operator) -> http://localhost:5173
cd frontend/booth
cp .env.example .env
npm install
npm run dev

# 2. Decoration Client (PWA HP Pengunjung) -> http://localhost:5175
cd frontend/decoration
cp .env.example .env
npm install
npm run dev

# 3. Admin Dashboard -> http://localhost:5174
cd frontend/dashboard
cp .env.example .env
npm install
npm run dev
```

> Port mengikuti `vite.config.js` masing-masing app: booth `5173`, dashboard `5174`, decoration `5175`.

---

## 🔌 Cara Menghubungkan Frontend ke Backend

Frontend (Vue.js) dan Backend (Laravel di Docker) berkomunikasi melalui HTTP REST API dan WebSocket (Realtime):

```mermaid
flowchart LR
    subgraph Browser ["Web Browser Pengunjung / Operator"]
        Booth["Booth Kiosk (Port 5173)"]
        Deco["Decoration PWA (Port 5175)"]
        Admin["Admin Dashboard (Port 5174)"]
    end

    subgraph DockerHost ["Docker Container (:8000)"]
        Nginx["Nginx Web Server (:80)"]
        Laravel["Laravel 11 PHP-FPM (:9000)"]
        Reverb["Laravel Reverb (:8080)"]
    end

    Booth -->|"REST API (VITE_API_URL)"| Nginx
    Deco -->|"REST API (VITE_API_URL)"| Nginx
    Admin -->|"REST API (VITE_API_URL)"| Nginx
    Nginx --> Laravel
    Deco <-->|"WebSocket Sync"| Reverb
    Booth <-->|"WebSocket Sync"| Reverb
```

### 1. Konfigurasi URL Frontend
Nilai env saat build mengambil prioritas tertinggi. Jika tidak diset, aplikasi otomatis memilih domain sesuai hostname (staging/production) dan hanya memakai `localhost` saat dijalankan lokal/LAN.

```env
VITE_API_URL=https://staging-api.angkasa.digital/api/v1
VITE_DASHBOARD_URL=https://staging-dashboard.angkasa.digital
VITE_BOOTH_URL=https://staging-photobooth.angkasa.digital
VITE_DECORATION_URL=https://staging-deco.angkasa.digital
```

Untuk production, ganti prefix `staging-` dengan domain produksi yang sesuai (`api`, `dashboard`, `photobooth`, `deco`).

### 2. CORS & Autentikasi Sanctum
Backend memakai `CORS_ALLOWED_ORIGINS` untuk origin lintas-app. Di `backend/.env` staging/production, sebutkan domain publik yang dipakai:
```env
CORS_ALLOWED_ORIGINS=https://staging-dashboard.angkasa.digital,https://staging-photobooth.angkasa.digital,https://staging-deco.angkasa.digital,https://staging-api.angkasa.digital
```

---

## 🔐 Manajemen Environment (.env)

| Lokasi | Template | Deskripsi & Variabel Kunci |
|---|---|---|
| `backend/.env` | `backend/.env.example` | Konfigurasi inti backend (`APP_KEY`, `MONGODB_URI`, `CLOUDINARY_*`, `MIDTRANS_*`, `REVERB_*`, `APP_PORT=8000`). |
| `frontend/booth/.env` | `frontend/booth/.env.example` | `VITE_API_URL`, `VITE_DASHBOARD_URL`, `VITE_DECORATION_URL` |
| `frontend/decoration/.env` | `frontend/decoration/.env.example` | `VITE_API_URL`, `VITE_BOOTH_URL`, `VITE_DASHBOARD_URL`, `VITE_DECORATION_URL` |
| `frontend/dashboard/.env` | `frontend/dashboard/.env.example` | `VITE_API_URL`, `VITE_BOOTH_URL`, `VITE_DASHBOARD_URL`, `VITE_DECORATION_URL` |

> ⚠️ **Aturan Penting:** Jangan pernah melakukan commit file `.env` ke Git! Semua file `.env` otomatis di-ignore. Hanya commit file `.env.example` dan `.env.ci`.

---

## 🎯 Fleksibilitas Arsitektur Docker

Tujuan utama penggunaan Docker di proyek AngkasaBooth adalah fleksibilitas penuh bagi tim:
1. **Multi-Stage Build (Dev vs Prod):**
   - **Mode Development:** Menggunakan volume bind-mount (`./backend:/var/www/html`) sehingga perubahan kode di host langsung aktif seketika (*hot-reload*) tanpa perlu build ulang image, ditambah dukungan Xdebug untuk profiling.
   - **Mode Production:** Standalone container tanpa dev-dependencies. `view:cache` dibuat saat build; `config:cache` dan `route:cache` dijalankan setelah `.env` final tersedia di server agar URL tidak terbakar ke `localhost`.
2. **Fleksibilitas Port & Remote DB:**
   - Ingin menjalankan di port selain 8000? Cukup ubah `APP_PORT=8080` di `backend/.env` tanpa menyentuh konfigurasi Docker.
   - Database memakai **MongoDB Atlas** (cloud) secara default, sehingga container backend ringan dan developer tim tidak perlu mengelola container database MongoDB lokal yang memakan RAM besar.

---

## 🧪 Mengapa GitHub Actions CI/CD Sering Merah?

Jika pengujian di backend lokal Anda sukses tetapi CI di GitHub Actions gagal (merah), penyebab umumnya adalah:

1. **Ambang Batas Coverage Minimal 70% (`--min=70`):**
   - Di CI (`.github/workflows/ci-backend.yml`), perintah yang dijalankan adalah:
     ```bash
     php artisan test --coverage --min=70
     ```
   - Di lokal developer sering hanya menjalankan `php artisan test` (tanpa `--coverage --min=70`). Meskipun semua test hijau, jika coverage kode fitur baru masih di bawah 70%, CI otomatis **FAIL**.
   - *Solusi:* Selalu tes lokal dengan `./dev.sh test-coverage`.
2. **Format Code Styling Laravel Pint (`./vendor/bin/pint --test`):**
   - CI memeriksa standar penulisan kode dengan Pint. Jika ada indentasi, spasi, atau import yang tidak rapi, CI akan gagal.
   - *Solusi:* Selalu jalankan `./dev.sh pint` sebelum membuat commit atau Pull Request.
3. **Perbedaan Database (Local MongoDB Service vs MongoDB Atlas):**
   - CI menjalankan service container lokal `mongo:7` (`mongodb://localhost:27017` via `.env.ci`), bukan cluster MongoDB Atlas.
   - Jika kode fitur bergantung pada konfigurasi khusus Atlas (misal: Atlas Search index) atau collection yang belum diseed, test di CI bisa gagal.
4. **Matriks Frontend CI (Lint, Typecheck, Build):**
   - `ci-frontend.yml` menguji 3 app sekaligus (`booth`, `decoration`, `dashboard`). Jika `package-lock.json` tidak sinkron dengan `package.json`, perintah `npm ci` di GitHub Actions akan langsung error.
   - *Solusi:* Pastikan `package-lock.json` ikut di-commit saat menginstal package baru.

## 🌍 Environment

| Env | Branch | Deploy | URL |
|-----|--------|--------|-----|
| Local | `feature/*` | Manual | localhost |
| Staging | `staging` | Frontend: otomatis (Vercel) · Backend: `deploy.sh staging` di VPS | staging-api.angkasa.digital |
| Production | `main` | Frontend: otomatis (Vercel) · Backend: `deploy.sh production` di VPS | api.angkasa.digital |

> Backend **tidak** di-deploy otomatis oleh CI — `deploy.sh` di VPS yang membangun
> image Docker. Panduan lengkap: [`docs/deploy/DEPLOY-ULANG-STAGING-PROD.md`](docs/deploy/DEPLOY-ULANG-STAGING-PROD.md).

## 📚 Dokumentasi

- [Design Reference (token, komponen, halaman)](design.md)
- [Panduan deploy ulang staging & production](docs/deploy/DEPLOY-ULANG-STAGING-PROD.md)
- [Decoration Client: PWA & Canvas Editor](docs/decoration/pwa-canvas-editor.md)
- [Environment: local](docs/environments/dev.md) · [staging](docs/environments/staging.md) · [production](docs/environments/prod.md)
- [Manajemen secret](docs/environments/secrets.md)
- [Notion Workspace](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
- [Task Board](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
- [SRS / SDS](https://app.notion.com/p/3dc1d2eab4df81f3aa03e18711d52955)
- [API Reference (Notion)](https://app.notion.com/p/3dc1d2eab4df818f98eec0647e84eadc)
- [Database Schema](https://app.notion.com/p/3dc1d2eab4df81b981ecdd092edc3d00)
- 📡 **Dokumentasi API RESTful (OpenAPI & Postman - AB-56):**
  - [Postman Public Workspace (Live)](https://www.postman.com/dhika26550-8023951/angkasa-booth)
  - [Swagger UI Interaktif Lokal](docs/api/index.html)
  - [Buka di Swagger Editor (Live Online)](https://editor.swagger.io/?url=https://raw.githubusercontent.com/dikapradnyanta/angkasa-photobooth/staging/docs/api/openapi.yaml)
  - [Buka di Redocly Viewer (Live Online)](https://redocly.github.io/redoc/?url=https://raw.githubusercontent.com/dikapradnyanta/angkasa-photobooth/staging/docs/api/openapi.yaml)
  - [Postman Collection](docs/api/angkasabooth-dashboard.postman_collection.json) & [Postman Environment](docs/api/angkasabooth-environment.postman_environment.json)
  - [Panduan Integrasi API](docs/api/README.md)

---

*AngkasaBooth — Fase F5 Hardening | Status: Beta (Development)*
