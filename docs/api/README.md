# 📡 Kontrak RESTful API — AngkasaBooth Admin Dashboard (AB-3)

Dokumen dan aset di dalam direktori ini berfungsi sebagai **sumber kebenaran tunggal (single source of truth)** komunikasi antara Frontend Admin Dashboard (Vue.js 3) dan Backend REST API (Laravel 11 + MongoDB Atlas).

---

## 📁 Struktur Berkas

```
docs/api/
├── openapi.yaml                                     # Spesifikasi lengkap OpenAPI 3.0.3
├── angkasabooth-dashboard.postman_collection.json   # Koleksi Postman v2.1.0
├── angkasabooth-environment.postman_environment.json# Environment Postman
├── mock-data/                                       # Kumpulan respons JSON normal & empty state
│   ├── dashboard-summary.json
│   ├── dashboard-summary-empty.json
│   ├── sessions-list.json
│   ├── sessions-empty.json
│   ├── session-detail.json
│   ├── presets-list.json
│   ├── assets-list.json
│   └── booth-telemetry.json
└── README.md
```

Mock data juga disinkronkan ke `frontend/dashboard/public/mock/` agar frontend dapat langsung melakukan fetch saat pengujian independen.

---

## 🚀 Penggunaan di Frontend (Vue.js 3)

Gunakan klien API yang tersedia di `frontend/dashboard/src/api/dashboardApi.js`:

```javascript
import { dashboardApi } from '@/api/dashboardApi'

// 1. Ambil data ringkasan dashboard (Normal)
const summary = await dashboardApi.getDashboardSummary({ range: 'Harian' })

// 2. Ambil data keadaan kosong (Empty State)
const emptySummary = await dashboardApi.getDashboardSummary({ range: 'Harian', empty: true })

// 3. Ambil riwayat sesi dengan filter status
const sessions = await dashboardApi.getSessions({ page: 1, limit: 10, status: 'Lunas' })
```

### Konfigurasi `.env`:
- `VITE_API_URL=http://localhost:8000/api/v1`
- `VITE_USE_MOCK=true` (Aktifkan untuk mock penuh tanpa backend lokal)
- Jika `VITE_USE_MOCK=false`, client akan mencoba request ke backend Laravel dan otomatis fallback ke mock data jika backend belum aktif/offline.
