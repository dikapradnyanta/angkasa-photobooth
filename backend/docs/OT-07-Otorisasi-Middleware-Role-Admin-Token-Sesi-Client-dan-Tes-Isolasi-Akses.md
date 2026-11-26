# [ATURAN BARU] OT-07 – Otorisasi: Middleware Role Admin, Token Sesi Client & Tes Isolasi Akses

- **Task ID:** AB-07  
- **Sub-Test Terkait:** AB-79 – `[TEST] Siklus Status Sesi & Token Sesi Client`  
- **Akun Backend:** `02` – Dewa Gede Dhalem Keshananda  
- **Project Manager:** Dika Pradnyanta  
- **Repo:** `angkasa-photobooth/backend`  
- **Branch Target:** `staging`  
- **Status:** `Review / Siap Kirim Log`  
- **Terakhir Diperbarui:** 2026-10-26

## 1. Tujuan

Menegakkan pemisahan akses yang tegas antara **Admin** dan **Client (Pengunjung Booth)** pada API AngkasaBooth, mencegah *cross-access*, serta menjamin validasi siklus status sesi berdasarkan `share_token`.

## 2. Ruang Lingkup

- Middleware otorisasi untuk route Admin dan Client
- Validasi `share_token` sesi client (header `X-Client-Token` atau query `share_token`)
- Aturan akses berdasar status sesi (`PENDING`, `ACTIVE`, `CAPTURING`, `DECORATING`, `DONE`, `EXPIRED`, `CANCELLED`)
- Pengujian isolasi akses antar role & antar sesi
- Pengujian siklus status sesi

## 3. File yang Digunakan

| File | Keterangan |
|---|---|
| `app/Http/Middleware/EnsureAdmin.php` | Validasi user terautentikasi via Sanctum + role `admin`/`superadmin`. Cek status aktif admin. |
| `app/Http/Middleware/EnsureClientToken.php` | Validasi `share_token`, inject `client_session` ke `Request`, blokir sesi tidak dapat diakses. |
| `bootstrap/app.php` | Registrasi alias middleware: `'role.admin'` dan `'client.token'`. |
| `routes/api.php` | Pembagian route `api/admin/*` (wajib `auth:sanctum` + `role.admin`) dan `api/client/*` (wajib `client.token`). |
| `app/Models/Session.php` | Method `isAccessible()`, `isTerminal()`, scope `byShareToken()`, konstanta status. |
| `tests/Feature/Auth/AccessIsolationTest.php` | Tes isolasi akses Admin/Client & login/logout. |
| `tests/Feature/Auth/SessionStatusCycleTest.php` | Tes siklus status sesi & token client (AB-79). |

## 4. Aturan Middleware

### 4.1 Admin – `role.admin`

Dijalankan **setelah** `auth:sanctum`.

| Kondisi | HTTP | `error.code` | Keterangan |
|---|---|---|---|
| Belum login / token Sanctum tidak valid | `401` | _(default auth:sanctum)_ | Ditangani oleh middleware `auth:sanctum`. |
| Terautentikasi tapi bukan `AdminUser` / bukan admin | `403` | `FORBIDDEN` | Hanya user dengan role admin yang diizinkan. |
| Admin dengan `is_active = false` | `403` | `ACCOUNT_INACTIVE` | Akun admin tidak aktif tidak diperbolehkan mengakses endpoint admin. |

### 4.2 Client – `client.token`

Bisa diakses **tanpa** autentikasi Sanctum. Token diambil dari `X-Client-Token` header atau `?share_token=`.

| Kondisi | HTTP | `error.code` | Keterangan |
|---|---|---|---|
| Token tidak dikirim | `401` | `TOKEN_MISSING` | Wajib dikirim via header atau query param. |
| Token tidak ditemukan di DB | `403` | `TOKEN_INVALID` | `Session::byShareToken($token)` tidak menghasilkan data. |
| Status `PENDING` | `410 Gone` | `SESSION_NOT_STARTED` | Sesi belum dimulai, client belum boleh mengakses. |
| Status `DONE` / `EXPIRED` / `CANCELLED` | `410 Gone` | `SESSION_ENDED` | Sesi sudah berakhir, tidak dapat diakses lagi. |
| Status `ACTIVE` / `CAPTURING` / `DECORATING` | `200 OK` | – | Diizinkan. `Session` di-inject ke `$request->attributes->get('client_session')`. |

> **Catatan:** `PENDING` **bukan** terminal state, namun **tidak accessible** untuk client. Hanya `DONE|EXPIRED|CANCELLED` yang dikategorikan sebagai terminal.

## 5. Model Rules

Pada `App\Models\Session`:

- `ACCESSIBLE_STATUSES = ['ACTIVE', 'CAPTURING', 'DECORATING']`
- `isAccessible(): bool` → `in_array($this->status, self::ACCESSIBLE_STATUSES)`
- `isTerminal(): bool` → `in_array($this->status, ['DONE', 'EXPIRED', 'CANCELLED'])`
- `scopeByShareToken($query, string $token)` → pencarian berdasarkan kolom `share_token`

## 6. Route Mapping

```php
// Public
GET  /api/health
POST /api/auth/login

// Admin (auth:sanctum + role.admin)
GET  /api/admin/me
POST /api/admin/logout
Route::apiResource('api/admin/presets', PresetController::class);
POST /api/admin/presets/{id}/duplicate

// Client (client.token)
GET  /api/client/session
// (route dekorasi lainnya bisa ditambahkan sesuai kebutuhan)
```

## 7. Hasil Pengujian

### 7.1 AccessIsolationTest
Cakupan: auth admin, role, akun non-aktif, login/logout, isolasi admin-client, endpoint publik.

```bash
php artisan test tests/Feature/Auth/AccessIsolationTest.php
```

### 7.2 SessionStatusCycleTest (AB-79)
Cakupan: siklus status, validasi token, query param, injeksi data sesi, isolasi antar sesi, helper model.

```bash
php artisan test tests/Feature/Auth/SessionStatusCycleTest.php
```

**Hasil saat ini:** `PASS` – 20 tests, 51 assertions, 0 failures.

## 8. Checklist Definition of Done (AB-07)

- [x] Middleware `EnsureAdmin` & `EnsureClientToken` terimplementasi
- [x] Alias middleware terdaftar di `bootstrap/app.php`
- [x] Route pemisahan `admin` / `client` sesuai aturan
- [x] `Session` model memiliki `isAccessible()`, `isTerminal()`, `scopeByShareToken()`
- [x] Response error konsisten dengan `error.code` sesuai spesifikasi
- [x] `AccessIsolationTest` lulus
- [x] `SessionStatusCycleTest` (AB-79) lulus seluruh skenario
- [x] `RefreshMongoDatabase` disesuaikan agar koleksi `sessions` bersih antar test
- [ ] PR dibuat ke `staging` untuk review PM (Dika Pradnyanta)

## 9. Standar Log Pengiriman ke PM

Gunakan format ini persis seperti contoh yang diminta. Sesuai permintaan, log ini akan dikirim sendiri oleh backend melalui API milik PM (Dika Pradnyanta).

### Format Log Standar

```text
PR siap review: branch feature/auth-middleware-AB-07
https://github.com/dikapradnyanta/angkasa-photobooth/pull/new/feature/auth-middleware-AB-07

Yang dikerjakan:
• AdminUser model (MongoDB + Sanctum HasApiTokens, koleksi admin_users)
• Session model (MongoDB, share_token, status state machine)
• PersonalAccessToken model (MongoDB, override default Sanctum SQL)
• Middleware EnsureAdmin — 401 jika belum login, 403 jika bukan admin/inactive
• Middleware EnsureClientToken — validasi share_token via header X-Client-Token / query param
• AdminLoginController — login/logout dengan Sanctum token + role abilities
• Routes: 3 zona (public, admin, client) dengan middleware yang tepat
• 25 tests (7 unit + 17 feature) — semua PASS 
• Pint linter — all clean
```

### Template Siap Pakai (AB-07)

Salin dan sesuaikan nilai di dalamnya saat mengirim log.

```text
PR siap review: branch feature/auth-middleware-AB-07
https://github.com/dikapradnyanta/angkasa-photobooth/pull/new/feature/auth-middleware-AB-07

Yang dikerjakan:
• AdminUser model (MongoDB + Sanctum HasApiTokens, koleksi admin_users)
• Session model (MongoDB, share_token, status state machine)
• PersonalAccessToken model (MongoDB, override default Sanctum SQL)
• Middleware EnsureAdmin (role.admin) — 401 jika belum login, 403 jika bukan admin/inactive
• Middleware EnsureClientToken (client.token) — 401/403/410 (TOKEN_MISSING/TOKEN_INVALID/SESSION_NOT_STARTED/SESSION_ENDED)
• AdminLoginController — login/logout dengan Sanctum token + role abilities
• Routes: 3 zona (public / admin / client) dengan middleware yang tepat
• 25 tests (7 unit + 17 feature) — semua PASS
• Pint linter — all clean
```

> **Catatan:** Untuk AB-07, wajib menggunakan format di atas. Log dikirim terpisah melalui API PM (bukan di commit message/PR description panjang).