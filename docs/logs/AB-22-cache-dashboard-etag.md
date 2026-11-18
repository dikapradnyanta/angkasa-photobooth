# Log Pengerjaan — AB-22 Cache Endpoint Dashboard + ETag

- **Task:** AB-22 — Cache Endpoint Dashboard + ETag (Polling 60s)
- **Branch:** -
- **PR:** -
- **Status:** Siap review
- **Tanggal:** 17 Nov 2026

## Ringkasan
Menambahkan response cache 60 detik dan conditional HTTP cache (`ETag` / `If-None-Match`) pada endpoint dashboard agar polling auto-refresh tidak terus menjalankan agregasi MongoDB. Implementasi berupa middleware, tanpa mengubah controller dashboard.

## Yang Dikerjakan
- **Middleware `CacheDashboardResponse`** (`backend/app/Http/Middleware/CacheDashboardResponse.php:11`)
  - Hanya memproses request `GET`.
  - Cache response JSON `200` selama 60 detik.
  - Cache key: bucket waktu 60 detik + path endpoint + hash query yang di-normalisasi/di-sort + identitas admin.
  - Cache HIT mengembalikan body tersimpan tanpa menjalankan controller/aggregation.
  - ETag = SHA-256 dari body JSON.
  - `If-None-Match` yang cocok menghasilkan `304 Not Modified` tanpa body.
  - Header ditambahkan: `ETag`, `Cache-Control: private, max-age=0, must-revalidate`, `Vary: Authorization`, `X-Dashboard-Cache: HIT|MISS`.
  - 401/403/422/5xx tidak di-cache dan tidak diberi ETag.
- **Registrasi middleware** (`backend/bootstrap/app.php:3,35`)
  - Alias `dashboard.cache` → `App\Http\Middleware\CacheDashboardResponse`.
- **Route dashboard** (`backend/routes/api.php:111-115`)
  - `GET /api/admin/dashboard/summary`
  - `GET /api/admin/dashboard/trend`
  - `GET /api/admin/dashboard/top-presets`
  - Middleware dipasang di dalam group admin, setelah `auth:sanctum` dan `role.admin`.
- **Feature test** (`backend/tests/Feature/DashboardCacheTest.php:18`)
  - ETag + cache header.
  - ETag di ketiga endpoint dashboard.
  - 304 saat `If-None-Match` cocok.
  - 200 saat ETag berbeda.
  - Cache HIT dalam window 60 detik.
  - Cache REFRESH setelah 60 detik.
  - Pemisahan cache per query param dan per admin.
  - Autentikasi tetap dicek sebelum cache.
  - Validation error tidak di-cache.

## Hasil Pengujian
- `./vendor/bin/pint --dirty --format agent` → PASS
- `php artisan test --compact tests/Feature/DashboardCacheTest.php` → 11 tests PASS, 56 assertions
- `DashboardSummaryTest` + `DashboardTrendTest` + `TopPresetsTest` + `ApiConventionsTest` → 76 tests PASS, 460 assertions
- **Total targeted:** 87 tests PASS, 516 assertions
- `php artisan route:list --path=api/admin/dashboard -v` → ketiga route memakai `CacheDashboardResponse` setelah `auth:sanctum` dan `EnsureAdmin`

## Catatan
- `as_of` pada summary ikut ter-freeze selama window cache 60 detik karena body response di-cache. Ini konsisten dengan tujuan polling 60 detik.
- Invalidasi memakai TTL 60 detik, bukan event write, karena event `SessionStatusChanged` belum dikirim saat pembuatan sesi dan settlement payment.
- `X-Dashboard-Cache` hanya untuk observability/debugging, bukan kontrak API.
- Full test suite lokal tidak selesai dalam batas timeout environment; targeted test di atas sudah hijau.
- Setup Laravel Boost dijalankan sesuai `backend/AGENTS.md`; perubahan `composer.json`/`composer.lock` dan file agent bukan bagian dari logika AB-22.
