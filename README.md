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

## 🚀 Quick Start

### Backend (Laravel)
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
# Isi MONGODB_URI, CLOUDINARY_*, MIDTRANS_* di .env
php artisan serve
```

### Frontend (Vue.js)
```bash
cd frontend/booth && npm install && npm run dev
cd frontend/decoration && npm install && npm run dev
cd frontend/dashboard && npm install && npm run dev
```

## 🌍 Environment

| Env | Branch | Deploy | URL |
|-----|--------|--------|-----|
| Local | `feature/*` | Manual | localhost |
| Staging | `staging` | Auto CI/CD | staging.angkasabooth.app |
| Production | `main` | Auto CI/CD | angkasabooth.app |

## 📚 Dokumentasi

- [Notion Workspace](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
- [Task Board](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
- [SRS / SDS](https://app.notion.com/p/3dc1d2eab4df81f3aa03e18711d52955)
- [API Reference](https://app.notion.com/p/3dc1d2eab4df818f98eec0647e84eadc)
- [Database Schema](https://app.notion.com/p/3dc1d2eab4df81b981ecdd092edc3d00)

---

*AngkasaBooth — Fase F1 Fondasi | Status: Beta (Development)*
