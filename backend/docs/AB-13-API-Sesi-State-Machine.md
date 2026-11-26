# AB-13 — API Sesi: Buat, Detail, Ubah Status + Validasi State Machine

## Ringkasan

API manajemen sesi foto booth dengan state machine yang ketat. Setiap sesi merepresentasikan satu penggunaan kiosk dari awal hingga selesai. Transisi status divalidasi — transisi ilegal ditolak dengan error spesifik.

---

## State Machine Sesi

```
             ┌─────────────────────────────────┐
             │                                 ▼
PENDING ──► ACTIVE ──► CAPTURING ──► DECORATING ──► DONE  ✓ terminal
   │           │            │              │
   │           │            └──────────────┤
   │           └─────────────────────────► CANCELLED  ✓ terminal
   └─────────────────────────────────────►
             │                             EXPIRED   ✓ terminal
             └────────────────────────────►
```

### Tabel Transisi yang Diizinkan

| Status Saat Ini | Status Tujuan yang Boleh              |
|-----------------|---------------------------------------|
| `PENDING`       | `ACTIVE`, `CANCELLED`, `EXPIRED`      |
| `ACTIVE`        | `CAPTURING`, `CANCELLED`, `EXPIRED`   |
| `CAPTURING`     | `DECORATING`, `CANCELLED`             |
| `DECORATING`    | `DONE`, `CANCELLED`                   |
| `DONE`          | *(terminal — tidak bisa berubah)*     |
| `EXPIRED`       | *(terminal — tidak bisa berubah)*     |
| `CANCELLED`     | *(terminal — tidak bisa berubah)*     |

---

## Perubahan File

### 1. `app/Models/Session.php` — Diperbarui

Penambahan state machine di model:

```php
const ALLOWED_TRANSITIONS = [
    'PENDING'    => ['ACTIVE', 'CANCELLED', 'EXPIRED'],
    'ACTIVE'     => ['CAPTURING', 'CANCELLED', 'EXPIRED'],
    'CAPTURING'  => ['DECORATING', 'CANCELLED'],
    'DECORATING' => ['DONE', 'CANCELLED'],
    'DONE'       => [],
    'EXPIRED'    => [],
    'CANCELLED'  => [],
];
```

Method baru:
- `canTransitionTo(string $newStatus): bool` — cek apakah transisi diizinkan
- `transitionTo(string $newStatus): void` — lakukan transisi + set timestamp otomatis

Timestamp otomatis:
- `started_at` → diisi saat transisi ke `ACTIVE`
- `completed_at` → diisi saat transisi ke `DONE`

---

### 2. `app/Http/Controllers/Admin/SessionController.php` — Dibuat Baru

Controller admin untuk manajemen sesi.

**Endpoint:**

| Method   | URL                                  | Aksi                                      |
|----------|--------------------------------------|-------------------------------------------|
| `POST`   | `/api/admin/sessions`                | Buat sesi baru (validasi kiosk + preset)  |
| `GET`    | `/api/admin/sessions`                | List sesi (paginated, filter)             |
| `GET`    | `/api/admin/sessions/{id}`           | Detail sesi + embed preset & kiosk        |
| `PATCH`  | `/api/admin/sessions/{id}/status`    | Ubah status (validasi state machine)      |
| `DELETE` | `/api/admin/sessions/{id}`           | Cancel sesi (soft: status → CANCELLED)    |

**POST /api/admin/sessions — Validasi:**
- `kiosk_id` harus ada di database
- `preset_id` harus ada dan `is_active = true`
- Kiosk tidak boleh punya sesi aktif (status ACTIVE/CAPTURING/DECORATING) → `409 KIOSK_BUSY`
- `session_number` di-generate via `Counter::nextVal('session_number')` (atomik, race-safe)
- `share_token` = 32 karakter random unik
- `amount_idr` = snapshot dari `preset.price_idr` saat sesi dibuat

**GET /api/admin/sessions — Filter:**
- `status` — filter by status
- `kiosk_id` — filter by kiosk
- `preset_id` — filter by preset
- `date_from` / `date_to` — filter by range tanggal
- `per_page` — jumlah per halaman (default: 15, max: 100)

**PATCH /api/admin/sessions/{id}/status — Validasi:**
- Status baru harus valid (dari `Session::STATUSES`)
- Transisi harus sesuai `ALLOWED_TRANSITIONS` → `422 INVALID_TRANSITION`
- Status baru tidak boleh sama dengan yang sekarang → `422 SAME_STATUS`
- Response selalu menyertakan `allowed_next` (transisi yang dibolehkan selanjutnya)

**Error Codes:**

| Code                 | HTTP | Keterangan                                     |
|----------------------|------|------------------------------------------------|
| `KIOSK_NOT_FOUND`    | 404  | Kiosk tidak ditemukan                          |
| `PRESET_NOT_FOUND`   | 404  | Preset tidak ditemukan / tidak aktif           |
| `KIOSK_BUSY`         | 409  | Kiosk sedang punya sesi aktif                  |
| `SESSION_NOT_FOUND`  | 404  | Sesi tidak ditemukan                           |
| `INVALID_TRANSITION` | 422  | Transisi status tidak diizinkan state machine  |
| `SAME_STATUS`        | 422  | Status baru sama dengan status saat ini        |
| `ALREADY_TERMINAL`   | 422  | Sesi sudah terminal, tidak bisa di-cancel      |

---

### 3. `database/factories/SessionFactory.php` — Diperbarui

Tambah `started_at` dan `completed_at` pada state yang relevan:
- `active()` → include `started_at: now()`
- `capturing()` & `decorating()` → include `started_at: now()`
- `done()` → include `started_at: now()-30min`, `completed_at: now()`

---

### 4. `routes/api.php` — Diperbarui

```php
// Sessions management (AB-13)
Route::post('sessions', [SessionController::class, 'store']);
Route::get('sessions', [SessionController::class, 'index']);
Route::get('sessions/{id}', [SessionController::class, 'show']);
Route::patch('sessions/{id}/status', [SessionController::class, 'updateStatus']);
Route::delete('sessions/{id}', [SessionController::class, 'destroy']);
```

---

## Response Format

### GET /api/admin/sessions/{id}

```json
{
  "data": {
    "_id": "...",
    "session_number": 42,
    "share_token": "abc123...",
    "kiosk_id": "...",
    "preset_id": "...",
    "status": "ACTIVE",
    "amount_idr": 35000,
    "photos": [],
    "decoration_data": [],
    "photo_count": 0,
    "is_terminal": false,
    "is_accessible": true,
    "allowed_next": ["CAPTURING", "CANCELLED", "EXPIRED"],
    "started_at": "2026-11-04T00:30:00Z",
    "completed_at": null,
    "preset": {
      "id": "...",
      "name": "2 Orang Strip",
      "price_idr": 35000,
      "photo_count": 4,
      "duration_sec": 90
    },
    "kiosk": {
      "id": "...",
      "name": "Kiosk Lobby 1",
      "location": "Lobby",
      "status": "ONLINE"
    }
  }
}
```

### PATCH /api/admin/sessions/{id}/status — Error Response

```json
{
  "error": {
    "code": "INVALID_TRANSITION",
    "message": "Transisi dari 'PENDING' ke 'DONE' tidak diizinkan.",
    "current_status": "PENDING",
    "allowed_next": ["ACTIVE", "CANCELLED", "EXPIRED"]
  }
}
```

---

## Test Coverage

**File:** `tests/Feature/Admin/SessionManagementTest.php`

**37 tests, 148 assertions — semua PASS**

| Group | Skenario | Jumlah Test |
|-------|----------|-------------|
| A. Buat Sesi | Berhasil, snapshot harga, kiosk busy, preset tidak aktif, 404, 409 | 8 |
| B. List Sesi | Paginated, filter status/kiosk_id, empty | 4 |
| C. Detail Sesi | 200 + preset & kiosk embed, 404 | 2 |
| D. Ubah Status | Semua transisi valid, started_at, completed_at, allowed_next, transisi ilegal, same status, 404, invalid value | 11 |
| E. Cancel | PENDING/ACTIVE → CANCELLED, tolak terminal, 404 | 5 |
| F. State Machine Unit | canTransitionTo semua path, isTerminal, isAccessible | 3 |
| G. Otorisasi | 401 semua endpoint | 1 |

---

## Cara Uji Manual

### 1. Buat sesi
```bash
POST /api/admin/sessions
Authorization: Bearer <token>
{ "kiosk_id": "...", "preset_id": "..." }
```

### 2. Mulai sesi (PENDING → ACTIVE)
```bash
PATCH /api/admin/sessions/{id}/status
Authorization: Bearer <token>
{ "status": "ACTIVE" }
```

### 3. Lanjut ke CAPTURING
```bash
PATCH /api/admin/sessions/{id}/status
{ "status": "CAPTURING" }
```

### 4. Coba transisi ilegal (akan ditolak)
```bash
PATCH /api/admin/sessions/{id}/status
{ "status": "DONE" }
# Response: 422 INVALID_TRANSITION
```

### 5. Cancel sesi
```bash
DELETE /api/admin/sessions/{id}
```

