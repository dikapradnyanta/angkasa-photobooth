# AB-10 — Konvensi API: Format Error Seragam, Data Kosong = 200, Idempotency-Key

> Menetapkan standar response API yang seragam di seluruh endpoint AngkasaBooth.  
> Berlaku untuk semua controller — admin, client, webhook, dan public.

---

## 1. Format Error Seragam

Semua error API mengembalikan format berikut (konsisten di **semua** endpoint):

```json
{
  "error": {
    "code": "ERROR_CODE_UPPERCASE",
    "message": "Pesan kegagalan yang jelas dalam bahasa Indonesia."
  }
}
```

### Kode Error Standar

| HTTP | `error.code` | Sumber |
|------|-------------|--------|
| 401 | `UNAUTHENTICATED` | Token tidak ada / tidak valid (Sanctum) |
| 403 | `FORBIDDEN` | Login tapi bukan admin |
| 403 | `ACCOUNT_INACTIVE` | Akun admin dinonaktifkan |
| 404 | `NOT_FOUND` | Route/endpoint tidak ditemukan |
| 405 | `METHOD_NOT_ALLOWED` | HTTP method tidak diizinkan |
| 422 | `VALIDATION_ERROR` | Validasi input gagal (dengan `error.fields`) |
| 429 | `TOO_MANY_REQUESTS` | Rate limit terlampaui |
| 4xx | (domain-specific) | Misal: `SESSION_NOT_FOUND`, `SHARE_LINK_EXPIRED` |
| 500 | `SERVER_ERROR` | Error internal server |

### Format Khusus: Validation Error (422)

Validation error menambahkan field `fields` yang berisi error per-field:

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data yang dikirim tidak valid.",
    "fields": {
      "name": ["The name field is required."],
      "price_idr": ["The price idr must be an integer."]
    }
  }
}
```

### Format Sukses

Format success tetap menggunakan format yang sudah ada:

```json
// Single resource
{ "data": { ... } }

// List dengan pagination
{ "data": [...], "meta": { "current_page": 1, "per_page": 15, "total": 42, "last_page": 3 } }

// Aksi dengan pesan
{ "data": { ... }, "message": "Sesi berhasil dibuat." }
```

---

## 2. Data Kosong = 200 OK

List endpoint **selalu** mengembalikan HTTP 200 meskipun data kosong.  
Jangan mengembalikan 404 hanya karena belum ada data.

```json
// GET /api/admin/presets (belum ada data)
HTTP 200
{ "data": [], "meta": { "current_page": 1, "per_page": 15, "total": 0, "last_page": 1 } }
```

| Endpoint | Data kosong |
|----------|------------|
| `GET /api/admin/presets` | 200 + `data: []` |
| `GET /api/admin/sessions` | 200 + `data: []` |
| `GET /api/admin/payments` | 200 + `data: []` |
| `GET /api/admin/invoices` | 200 + `data: []` |

---

## 3. Idempotency-Key

Header `Idempotency-Key` memastikan request mutasi yang dikirim ulang tidak memproses dua kali.

### Cara Kerja

```
Client → POST /api/admin/sessions
         Header: Idempotency-Key: uuid-unik-per-operasi

Server:
  1. Baca header Idempotency-Key
  2. Cek cache (key = idempotency:{METHOD}:{path_hash}:{key})
  3a. Cache HIT → kembalikan response tersimpan + X-Idempotent-Replayed: true
  3b. Cache MISS → proses request → simpan response ke cache (TTL 24 jam)
```

### Header Request (Opsional)

| Header | Tipe | Keterangan |
|--------|------|-----------|
| `Idempotency-Key` | string (maks 128 char) | UUID atau string unik per operasi |

### Header Response

| Header | Nilai | Keterangan |
|--------|-------|-----------|
| `X-Idempotent-Replayed` | `true` | Response dikembalikan dari cache (bukan diproses ulang) |

### Endpoint yang Wajib Menggunakan Idempotency-Key

| Endpoint | Risiko tanpa key |
|----------|-----------------|
| `POST /api/admin/sessions` | Duplikat sesi |
| `POST /api/admin/payments/charge` | **Double charge** ke Midtrans |
| `POST /api/admin/payments/{id}/cancel` | Pembatalan ganda |
| `POST /api/admin/presets` | Duplikat preset |
| `POST /api/admin/presets/{id}/duplicate` | Duplikat berlipat |
| `POST /api/admin/invoices/{id}/mark-paid` | Double mark paid |
| `POST /api/admin/invoices/{id}/cancel` | Double cancel |

### Aturan Key

- **Panjang:** Maksimum 128 karakter. Lebih panjang → 422 `IDEMPOTENCY_KEY_TOO_LONG`
- **Scope:** Per endpoint (method + path). Key sama di endpoint berbeda tidak saling interferensi
- **Cache TTL:** 24 jam sejak request pertama
- **Error di-cache:** 4xx response juga di-cache (tidak hanya 2xx)
- **5xx tidak di-cache:** Server error tidak di-cache — client boleh retry

### Contoh Penggunaan (Client/Frontend)

```javascript
// Buat UUID sekali per operasi, simpan di localStorage jika perlu retry
const idempotencyKey = crypto.randomUUID(); // contoh: "550e8400-e29b-41d4-a716-446655440000"

fetch('/api/admin/sessions', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer ' + token,
    'Idempotency-Key': idempotencyKey,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({ kiosk_id, preset_id }),
});
```

---

## 4. Implementasi

### Exception Handler (`bootstrap/app.php`)

Menangkap exception bawaan Laravel dan mem-format ulang ke konvensi AngkasaBooth:

| Exception | HTTP | `error.code` |
|-----------|------|-------------|
| `ValidationException` | 422 | `VALIDATION_ERROR` + `error.fields` |
| `AuthenticationException` | 401 | `UNAUTHENTICATED` |
| `NotFoundHttpException` | 404 | `NOT_FOUND` |
| `HttpException` (403, 405, 429) | varies | `FORBIDDEN`, `METHOD_NOT_ALLOWED`, `TOO_MANY_REQUESTS` |

### Idempotency Middleware (`app/Http/Middleware/EnsureIdempotency.php`)

Alias: `idempotency`. Didaftarkan di `bootstrap/app.php`.  
Menggunakan Laravel Cache (driver default dari `config/cache.php`).

### Route Registration (`routes/api.php`)

```php
Route::post('sessions', [SessionController::class, 'store'])->middleware('idempotency');
Route::post('payments/charge', [PaymentController::class, 'charge'])->middleware('idempotency');
// dst.
```

---

## 5. Tests

File: `tests/Feature/ApiConventionsTest.php`  
**16 tests, 51 assertions — semua PASS** (berjalan bersama dengan webhook tests: total 41 tests)

| Skenario | Test |
|----------|------|
| ValidationException → VALIDATION_ERROR | `validation_error_returns_formatted_json_with_error_code` |
| error.fields berisi per-field errors | `validation_error_contains_field_level_errors` |
| Tanpa token → UNAUTHENTICATED | `unauthenticated_request_returns_formatted_401` |
| Route tidak ada → NOT_FOUND | `unknown_route_returns_formatted_404` |
| Tidak ada stack trace di response | `error_response_never_leaks_stack_trace` |
| Data kosong = 200 (presets) | `empty_preset_list_returns_200_with_empty_data` |
| Data kosong = 200 (sessions) | `empty_session_list_returns_200_with_empty_data` |
| Data kosong = 200 (invoices) | `empty_invoice_list_returns_200_with_empty_data` |
| Data kosong = 200 (payments) | `empty_payment_list_returns_200_with_empty_data` |
| Tanpa key → diproses normal | `request_without_idempotency_key_is_processed_normally` |
| Key > 128 char → 422 | `idempotency_key_too_long_returns_422` |
| Key = 128 char → valid | `idempotency_key_at_max_length_is_accepted` |
| Duplikat key → cached response | `duplicate_request_with_same_key_returns_cached_response` |
| Key berbeda → request baru | `different_idempotency_keys_are_independent_requests` |
| Idempotency mencegah duplikat sesi | `idempotency_prevents_duplicate_resource_creation` |
| Key scoped per endpoint | `idempotency_key_scope_is_per_endpoint` |

File webhook yang juga di-update: `tests/Feature/Webhook/MidtransWebhookTest.php`  
(Format error webhook diseragamkan → 25 tests PASS)

---

## 6. Breaking Changes & Migrasi

### Perubahan format Webhook Controller

Format lama:
```json
{"status": "error", "message": "Invalid signature."}
```

Format baru (seragam):
```json
{"error": {"code": "INVALID_SIGNATURE", "message": "Signature tidak valid."}}
```

> [!IMPORTANT]
> Jika Midtrans atau sistem eksternal lain membaca body response webhook, perlu disesuaikan. Untuk Midtrans sendiri, mereka hanya peduli HTTP status code (bukan body).

### Validation Error Format

Format lama (default Laravel):
```json
{"message": "The name field is required.", "errors": {"name": [...]}}
```

Format baru:
```json
{"error": {"code": "VALIDATION_ERROR", "message": "...", "fields": {"name": [...]}}}
```

