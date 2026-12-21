# AngkasaBooth — AI Context & Workflow Rules

> Dokumen ini adalah **sumber kebenaran utama** untuk AI assistant (Antigravity, GitHub Copilot, dll.)
> yang bekerja di proyek ini. Baca ini PERTAMA sebelum mengerjakan task apapun.

---

## 🏗️ Proyek

**AngkasaBooth** adalah aplikasi photobooth multiplatform yang terdiri dari tiga produk:
- **Booth Web App** — Vue.js 3, mode kiosk operator (kamera live, foto, upload Cloudinary)
- **Decoration Client** — Vue.js PWA, akses via QR di HP pengunjung (stiker, teks real-time)
- **Admin Dashboard** — Vue.js 3, statistik, pendapatan, preset & aset

---

## 🛠️ Tech Stack

```
Backend  : Laravel 11 + Sanctum (JWT) + MongoDB Atlas + Cloudinary + Midtrans + Reverb
Frontend : Vue.js 3 (Composition API) + Vite + Pinia + Vue Router 4
Database : MongoDB Atlas (NoSQL, via mongodb/laravel-mongodb)
Storage  : Cloudinary (foto & aset)
Payment  : Midtrans QRIS (sandbox → production)
Realtime : Laravel Reverb (WebSocket)
```

---

## 📁 Struktur Direktori

```
angkasabooth/
├── backend/                  # Laravel 11 API
│   ├── app/Http/Controllers/ # API Controllers
│   ├── app/Models/           # Eloquent Models (MongoDB)
│   ├── routes/api.php        # Semua API routes
│   └── tests/                # PHPUnit tests
├── frontend/
│   ├── booth/                # Booth Web App
│   ├── decoration/           # Decoration Client PWA
│   └── dashboard/            # Admin Dashboard
├── .github/
│   ├── workflows/            # CI/CD GitHub Actions
│   └── PULL_REQUEST_TEMPLATE.md
├── .agents/                  # ← Kamu sedang di sini
│   ├── GEMINI.md             # AI context utama
│   ├── rules/                # Aturan coding & workflow
│   └── skills/               # Skill spesifik proyek
└── docs/
    ├── environments/           # Panduan env local/staging/prod + secret
    ├── deploy/                 # Panduan deploy ulang staging & production
    ├── decoration/             # Decoration Client: PWA & Canvas Editor
    └── api/                    # Dokumentasi REST API (OpenAPI/Postman)
```

---

## 🔀 Git Flow (Wajib Diikuti)

```
main (protected)
  └── staging (protected)
        ├── feature/<nama>-AB-<id>
        ├── fix/<nama>-AB-<id>
        └── chore/<nama>-AB-<id>
```

**Aturan:**
- Branch baru SELALU dari `staging`, bukan `main`
- Nama branch HARUS menyertakan ID Notion (contoh: `feature/login-google-AB-12`)
- Tidak ada commit langsung ke `main` atau `staging`
- Semua merge via Pull Request + CI hijau

---

## 📋 Notion Integration

- **Workspace:** https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d
- **Task Board (database_id):** `9d49c80f-68f6-46f1-b439-f393a5ee04d2`
- **Notion MCP Server:** tersedia di Antigravity IDE (gunakan untuk update status task)

**Format mention task di commit/PR:** `AB-XX`
Contoh: `feat(api): auth JWT dengan role admin AB-23`

---

## ✅ Definition of Done (DoD)

Task hanya boleh dipindah ke "Done" jika:
1. CI GitHub Actions **hijau** (semua workflow pass)
2. Semua **Acceptance Criteria** di Notion task tercentang
3. **PR sudah di-review** oleh minimal 1 orang
4. **Sudah di-test** di environment staging (bukan local saja)
5. Tidak ada **console error** di browser / Laravel log

---

## 🏛️ Arsitektur Backend (Laravel)

```
routes/api.php → Controller → Service (opsional) → Model (MongoDB)
                    ↓
              FormRequest (validasi)
                    ↓
              Resource (response format)
```

**Naming convention:**
- Controller: `SessionController`, `AssetController`
- Model: `Session`, `Preset`, `Asset`, `Payment`
- Resource: `SessionResource`, `PresetResource`
- Request: `StoreSessionRequest`, `UpdatePresetRequest`

**Auth:** Sanctum token-based. Role: `admin` (login) dan `client` (token sesi, tanpa login).

---

## 🎨 Arsitektur Frontend (Vue.js 3)

```
views/ → components/ → composables/ → stores/ (Pinia) → api/ (Axios)
```

**Naming convention:**
- Views: `PascalCase.vue` (contoh: `BoothCapture.vue`)
- Components: `PascalCase.vue` dengan prefix fitur (contoh: `BoothCamera.vue`)
- Composables: `useNama.js` (contoh: `useCamera.js`)
- Stores: `useNamaStore.js` (contoh: `useSessionStore.js`)

---

## 🔑 MongoDB Collections

| Collection | Deskripsi |
|------------|-----------|
| `users` | Admin accounts |
| `sessions` | Sesi booth (foto, status, client_token) |
| `photos` | Metadata foto (Cloudinary URL, sesi_id) |
| `presets` | Template frame/filter |
| `assets` | Stiker, frame, overlay |
| `payments` | Record transaksi Midtrans |

---

## 🚫 Pantangan (Jangan Dilakukan)

- Jangan simpan credentials (API key, secret) di kode atau file yang di-commit
- Jangan commit ke `main` atau `staging` langsung
- Jangan skip test/CI karena "darurat" — buat branch `hotfix/` dan PR normal
- Jangan gunakan `dd()` / `var_dump()` di kode production
- Jangan hardcode URL API di frontend — selalu gunakan `VITE_API_URL` dari `.env`

---

## 📚 Referensi Cepat

| Dokumen | Link |
|---------|------|
| SRS / SDS | https://app.notion.com/p/3dc1d2eab4df81f3aa03e18711d52955 |
| API Reference | https://app.notion.com/p/3dc1d2eab4df818f98eec0647e84eadc |
| Database Schema | https://app.notion.com/p/3dc1d2eab4df81b981ecdd092edc3d00 |
| Design System | https://app.notion.com/p/3dc1d2eab4df81968864dd1d162c9382 |
| Task Board | https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d |
| GitHub Repo | https://github.com/dikapradnyanta/angkasa-photobooth |
