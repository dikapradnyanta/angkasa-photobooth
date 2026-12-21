# 📡 Kontrak RESTful API — AngkasaBooth Admin Dashboard (AB-3 & AB-56)

> **Task Board:** [AB-3 — Tulis kontrak API dashboard (OpenAPI/Postman)](https://app.notion.com/p/Tulis-kontrak-API-dashboard-OpenAPI-Postman-mock-data-untuk-frontend-3ea1d2eab4df815abc31f68060b31346) & [AB-56 — Publikasi dokumentasi API (Postman/Swagger) dan tautannya](https://app.notion.com/p/Publikasi-dokumentasi-API-Postman-Swagger-dan-tautannya-3ea1d2eab4df81d8bd51d33ccc05ac37)  
> **Penanggung Jawab:** Dika Pradnyanta (Project Lead / PM)  
> **Area / Modul:** Integrasi & Dokumentasi / F1 Fondasi & F3 Dashboard  
> **Standar Spesifikasi:** OpenAPI 3.1 (di-generate otomatis dari kode) & Postman Collection v2.1.0  

---

## 🌐 Akses Dokumentasi API Online

Dokumentasi API AngkasaBooth dapat diakses dan diuji secara interaktif melalui beberapa opsi berikut:

| Opsi Akses | Tautan / Cara Membuka | Keterangan |
| :--- | :--- | :--- |
| **Postman Public Workspace** | [Buka Postman Public Workspace](https://www.postman.com/dhika26550-8023951/angkasa-booth) | Workspace publik resmi Postman berisi seluruh koleksi & environment |
| **Swagger UI Interaktif** | [Buka `docs/api/index.html`](index.html) | Buka berkas HTML langsung di browser untuk antarmuka interaktif Swagger UI |
| **Swagger Editor Online** | [Buka di Swagger Editor (Live)](https://editor.swagger.io/?url=https://raw.githubusercontent.com/dikapradnyanta/angkasa-photobooth/staging/docs/api/openapi.yaml) | Render otomatis dari branch `staging` di editor.swagger.io |
| **Redoc Live Viewer** | [Buka di Redocly (Live)](https://redocly.github.io/redoc/?url=https://raw.githubusercontent.com/dikapradnyanta/angkasa-photobooth/staging/docs/api/openapi.yaml) | Tampilan dokumentasi API model 3-kolom yang elegan |
| **Koleksi Postman** | [`angkasabooth-dashboard.postman_collection.json`](angkasabooth-dashboard.postman_collection.json) | Koleksi lengkap endpoint + tests & pre-request script |
| **Environment Postman** | [`angkasabooth-environment.postman_environment.json`](angkasabooth-environment.postman_environment.json) | Variabel environment (Local, Staging, Auth JWT) |

---

## 🎯 Tujuan & Cakupan Task

Dokumen dan aset di dalam folder ini berfungsi sebagai **sumber kebenaran tunggal (single source of truth)** bagi komunikasi antara **Frontend Admin Dashboard (Vue.js 3)** dan **Backend REST API (Laravel 11 + MongoDB Atlas)**.

Dengan kontrak API dan dataset mock ini:
1. **Frontend Engineer** dapat langsung mengembangkan UI dashboard, grafik statistik, katalog preset/aset, serta riwayat sesi secara independen tanpa terhambat ketersediaan backend.
2. **Backend Engineer** memiliki acuan pasti terkait struktur request payload, format response JSON, parameter query, kode status HTTP, dan validasi data.
3. **Mendukung State UI Komprehensif:** Termasuk contoh respons **Data Kosong (Empty State)** yang valid untuk memverifikasi tampilan UI ketika bilik foto baru dibuka atau belum memiliki transaksi.

---

## 📁 Struktur Berkas API

```
docs/api/
├── openapi.yaml                                 # Spesifikasi lengkap OpenAPI 3.1 (generated dari kode)
├── angkasabooth-dashboard.postman_collection.json # Koleksi Postman v2.1.0 (dengan mock responses & tests)
├── angkasabooth-environment.postman_environment.json # Environment Postman (Local, Staging, Auth token)
├── mock-data/                                   # Kumpulan file JSON response nyata & mock
│   ├── dashboard-summary.json                  # Data normal ringkasan transaksi & grafik harian
│   ├── dashboard-summary-empty.json            # Data kosong (Empty State) untuk evaluasi UI
│   ├── sessions-list.json                      # Riwayat sesi dengan pagination & filter status
│   ├── sessions-empty.json                     # Data sesi kosong (0 transaksi)
│   ├── session-detail.json                     # Rincian sesi lengkap (invoice, foto pose, status cetak)
│   ├── presets-list.json                       # Katalog paket preset foto
│   ├── assets-list.json                        # Katalog frame dan stiker dekorasi
│   └── booth-telemetry.json                    # Status hardware (kamera, printer DNP, gateway QRIS)
└── README.md                                    # Panduan integrasi ini
```

Salinan data mock juga disinkronkan ke `frontend/dashboard/public/mock/` agar aplikasi frontend dapat langsung melakukan `fetch('/mock/filename.json')` pada mode pengembangan.

---

## 🔁 Generate Ulang Dokumentasi (otomatis dari kode)

`openapi.yaml` **tidak ditulis manual**. Seluruh path, parameter, request body, status code, dan
skema respons di-infer langsung dari route + controller memakai
[Scramble](https://scramble.dedoc.co) (`backend/config/scramble.php`).

```bash
cd backend
composer install
php artisan api:docs     # menulis ../docs/api/openapi.yaml
```

Aturan maintensinya:

- Jalankan ulang setiap kali route/controller/validasi berubah, lalu commit `docs/api/openapi.yaml` bersama kodenya.
- `php artisan test --filter=ApiDocsTest` gagal bila ada route `/api/*` yang belum terdokumentasi.
- Skema keamanan otomatis: `bearerAuth` (Sanctum — admin & booth) dan `clientTokenAuth` (header `X-Client-Token` — pengunjung via share token); endpoint publik ditandai `security: []`.
- Koleksi Postman di folder ini tetap dibuat manual (saved mock response & skrip test) — **jangan** digenerate ulang agar data mock tidak tertimpa.

---

## 🚀 Panduan Penggunaan untuk Frontend Engineer

### 1. Menggunakan Mock Adapter di Vue.js 3
Klien API telah disediakan di `frontend/dashboard/src/api/dashboardApi.js`.

```javascript
import { dashboardApi } from '@/api/dashboardApi'

// 1. Ambil data ringkasan dashboard (Normal)
const summary = await dashboardApi.getDashboardSummary({ range: 'Harian' })

// 2. Ambil data keadaan kosong (Empty State)
const emptySummary = await dashboardApi.getDashboardSummary({ range: 'Harian', empty: true })

// 3. Ambil riwayat sesi dengan filter status
const sessions = await dashboardApi.getSessions({ page: 1, limit: 10, status: 'Lunas' })
```

### 2. Mengaktifkan Mode Mock Penuh di `.env`
Cukup tambahkan flag berikut di `frontend/dashboard/.env`:
```env
VITE_API_URL=http://localhost:8000/api/v1
VITE_USE_MOCK=true
```
Jika `VITE_USE_MOCK=false`, klien akan mencoba memanggil backend Laravel lokal dan otomatis melakukan fallback ke mock data jika backend belum aktif.

---

## 📮 Panduan Penggunaan Postman

1. Buka aplikasi **Postman**.
2. Klik tombol **Import** di pojok kiri atas.
3. Pilih berkas:
   - `docs/api/angkasabooth-dashboard.postman_collection.json`
   - `docs/api/angkasabooth-environment.postman_environment.json`
4. Pilih environment **AngkasaBooth - Local Development**.
5. Seluruh endpoint telah dikelompokkan ke dalam folder logis:
   - `01. Autentikasi Admin`
   - `02. Dashboard & Telemetri`
   - `03. Riwayat Sesi & Invoices`
   - `04. Presets (Katalog Paket Foto)`
   - `05. Assets (Frames & Stickers)`
6. Klik tab **Examples** pada setiap request untuk melihat simulasi response **200 OK Normal**, **200 OK Data Kosong**, **401 Unauthorized**, dan **422 Validation Error**.

Untuk **seluruh** endpoint (bukan hanya alur dashboard), import `openapi.yaml` juga di Postman:
**Import → Upload File → `docs/api/openapi.yaml`** (Postman mendukung OpenAPI 3.1), lalu pilih
"Generate a collection" agar semua endpoint & status code ikut terbawa.

> **Keamanan environment Postman:** `angkasabooth-environment.postman_environment.json`
> adalah template aman dan boleh di-commit. Salin menjadi berkas bernama
> `*-private.postman_environment.json` atau `*-local.postman_environment.json`,
> isi `admin_token` dan ID staging di salinan tersebut, lalu jangan commit.

---

## 📋 Ringkasan Endpoint Utama

| Method | Endpoint | Auth | Fungsi | Contoh Response Kosong |
|--------|----------|------|--------|------------------------|
| `POST` | `/api/v1/auth/google` | Publik | Verifikasi Google ID Token & terbitkan JWT | - |
| `POST` | `/api/v1/auth/logout` | Bearer JWT | Invalidasi sesi admin | - |
| `GET` | `/api/v1/dashboard` | Bearer JWT | Ringkasan omzet, grafik tren, top preset, telemetri | `dashboard-summary-empty.json` |
| `GET` | `/api/v1/sessions` | Bearer JWT | Riwayat sesi foto (filter, cari, urut, pagination) | `sessions-empty.json` |
| `GET` | `/api/v1/sessions/:id` | Bearer JWT | Rincian sesi, URL foto Cloudinary, token QR | - |
| `POST` | `/api/v1/sessions` | Bearer JWT | Inisiasi sesi baru dari operator (diskon opsional) | - |
| `PATCH` | `/api/v1/sessions/:id/status`| Bearer JWT | Transisi status sesi (`PAID`, `PRINTING`, dll.) | - |
| `GET` | `/api/v1/presets` | Bearer JWT | Daftar katalog paket foto | `[]` |
| `POST` | `/api/v1/presets` | Bearer JWT | Buat paket preset baru | - |
| `GET` | `/api/v1/assets` | Bearer JWT | Daftar frame & stiker booth | `{ frames: [], stickers: [] }` |
| `GET` | `/api/v1/booths/me` | Bearer JWT | Konfigurasi booth & telemetri hardware | - |
| `PUT` | `/api/v1/booths/me` | Bearer JWT | Perbarui nama, lokasi, dan `screen_timeout_seconds` (`hardware_info` read-only) | - |
| `POST` | `/api/booth/heartbeat` | Bearer token ability `booth` | Tandai kiosk ONLINE & perbarui telemetri (saat mount dan tiap 30 detik) | - |

> `GET /api/v1/dashboard` mendukung ETag: simpan header `ETag` dari respons pertama dan kirim kembali sebagai header `If-None-Match`; bila data belum berubah server mengembalikan `304 Not Modified` tanpa body. Untuk admin dengan `kiosk_id`, filter kiosk dipaksa server-side — `?kiosk_id=` milik kiosk lain ditolak `403 FORBIDDEN`.

> **Catatan kontrak terbaru:**
> - Email Google yang belum terdaftar otomatis dibuat sebagai **operator booth** beserta kiosknya; bukan akun administrator website.
> - Seluruh endpoint `/api/v1/*` membutuhkan token dengan ability `admin` atau `superadmin`. Token `booth`/`decoration` ditolak `403`, dan akses sesi dibatasi ke kiosk milik admin.
> - `POST /api/auth/handoff/exchange` wajib mengirim header `Origin` yang sama persis dengan URL aplikasi tujuan (`app.frontend_url`, `app.booth_url`, atau `app.decoration_url`). Kode hanya dihapus setelah validasi berhasil.
> - `POST /api/webhooks/midtrans` memverifikasi signature, lalu mengambil status dan nominal dari Midtrans; payload yang dipalsukan tidak dapat menandai pembayaran menjadi `PAID`. Kegagalan gateway mengembalikan `502 MIDTRANS_ERROR`.
> - `GET /api/admin/invoices` menerima `date_from` dan `date_to` dalam WIB (`Asia/Jakarta`); `date_to` termasuk sampai akhir hari, dan `invoice_ref` memakai tanggal WIB.
> - `POST /api/admin/payments/{id}/cancel` mengembalikan `502 MIDTRANS_ERROR` jika gateway gagal dan tidak menimpa status menjadi `FAILED`; pembayaran yang sudah lunas dipulihkan menjadi `PAID`.
> - `GET /api/client/payments/status` dapat mengembalikan `200` dengan `data.gateway_error: true` saat gateway bermasalah; klien sebaiknya polling ulang.
> - `Idempotency-Key` yang masih diproses mengembalikan `409 IDEMPOTENCY_IN_PROGRESS` (lock 60 detik).

---

## ✅ Verifikasi Keselarasan Kebutuhan (DoD)

- [x] Sesuai dengan spesifikasi **SRS/SDS AngkasaBooth (FR-009 & FR-010)**.
- [x] Format data kompatibel dengan skema koleksi MongoDB Atlas (`sessions`, `presets`, `assets`, `users`).
- [x] Berkas OpenAPI 3.1 valid dan dapat dirender di Swagger Editor maupun Redoc.
- [x] Koleksi Postman siap pakai dengan script environment dan saved mock responses.
- [x] Menyediakan mock data terpisah untuk kondisi **Normal** dan **Data Kosong (Empty State)** sesuai instruksi task.
