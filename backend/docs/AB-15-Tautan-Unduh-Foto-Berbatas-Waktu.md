# AB-15 — Tautan Unduh Foto Berbatas Waktu

> Endpoint public untuk mengakses foto sesi via tautan berbatas waktu.  
> Tautan aktif selama **24 jam** sejak sesi selesai (DONE).  
> Mengembalikan **410 Gone** jika tautan sudah kedaluwarsa.

---

## Endpoint

```
GET /api/share/{token}
```

- **Auth:** Tidak diperlukan (public endpoint)
- **Keamanan:** `share_token` adalah random string 32 karakter — tidak bisa ditebak
- Token otomatis di-generate saat sesi dibuat dan dikirim ke kiosk via QR code

---

## Response

### ✅ 200 OK — Tautan valid, sesi selesai

```json
{
  "data": {
    "session_number": 1042,
    "status": "DONE",
    "photos": [
      "https://res.cloudinary.com/angkasa/image/upload/v1/photo1.jpg",
      "https://res.cloudinary.com/angkasa/image/upload/v1/photo2.jpg"
    ],
    "photo_count": 2,
    "final_image_url": "https://res.cloudinary.com/angkasa/image/upload/v1/final.jpg",
    "completed_at": "2026-11-03T10:00:00+00:00",
    "share_link_expires_at": "2026-11-04T10:00:00+00:00",
    "hours_remaining": 23
  }
}
```

### ⏳ 202 Accepted — Sesi masih berlangsung

Dikembalikan saat sesi dalam status ACTIVE, CAPTURING, atau DECORATING.

```json
{
  "data": {
    "status": "in_progress",
    "message": "Sesi foto sedang berlangsung. Tautan unduh akan tersedia setelah sesi selesai.",
    "session_status": "DECORATING"
  }
}
```

### ❌ 404 Not Found — Token tidak ditemukan

```json
{
  "error": {
    "code": "SHARE_LINK_NOT_FOUND",
    "message": "Tautan tidak valid atau tidak ditemukan."
  }
}
```

### ⛔ 410 Gone — Tautan expired

```json
{
  "error": {
    "code": "SHARE_LINK_EXPIRED",
    "message": "Tautan unduh foto sudah kedaluwarsa (lebih dari 24 jam sejak sesi selesai).",
    "expired_at": "2026-11-03T10:00:00+00:00"
  }
}
```

### ⛔ 410 Gone — Sesi tidak tersedia (PENDING/CANCELLED/EXPIRED)

```json
{
  "error": {
    "code": "SHARE_LINK_UNAVAILABLE",
    "message": "Tautan unduh tidak tersedia untuk sesi ini."
  }
}
```

---

## Logika Validasi

```
token diterima
    │
    ├─ Session tidak ditemukan? → 404 SHARE_LINK_NOT_FOUND
    │
    ├─ Session isAccessible() (ACTIVE/CAPTURING/DECORATING)? → 202 in_progress
    │
    ├─ Session bukan DONE? (PENDING/CANCELLED/EXPIRED) → 410 SHARE_LINK_UNAVAILABLE
    │
    ├─ Session DONE tapi share_link_expires_at sudah lewat? → 410 SHARE_LINK_EXPIRED
    │
    └─ ✅ Valid → 200 dengan data foto
```

---

## Implementasi

### Route (routes/api.php)

```php
// Public endpoint — keamanan via share_token yang tidak bisa ditebak (32 char)
Route::get('/share/{token}', [ShareController::class, 'show']);
```

### Controller (app/Http/Controllers/ShareController.php)

Menangani semua skenario di atas. Tidak ada middleware auth.

### Model (app/Models/Session.php)

Tiga method baru ditambahkan:

| Method | Keterangan |
|--------|-----------|
| `activateShareLink(int $hours = 24)` | Set `share_link_expires_at = completed_at + N jam` |
| `isShareLinkValid(): bool` | True jika status DONE dan expires_at di masa depan |
| `isShareLinkExpired(): bool` | True jika expires_at sudah lewat atau null |

`transitionTo('DONE')` otomatis memanggil `activateShareLink()` sehingga tidak perlu set manual di controller.

### Factory (database/factories/SessionFactory.php)

| State | Keterangan |
|-------|-----------|
| `done()` | Status DONE, share_link_expires_at = now() + 24h |
| `doneExpired()` | Status DONE, share_link_expires_at = 1 jam lalu (expired) |

---

## Field Database

| Field | Tipe | Keterangan |
|-------|------|-----------|
| `share_token` | string(32) | Token unik untuk akses share link |
| `share_link_expires_at` | datetime | Waktu kedaluwarsa tautan (completed_at + 24h) |
| `completed_at` | datetime | Waktu sesi selesai (set saat transisi ke DONE) |

---

## Tests

File: `tests/Feature/ShareControllerTest.php`  
**27 tests, 70 assertions — semua PASS**

| Skenario | HTTP | Test |
|----------|------|------|
| Valid DONE session | 200 | `returns_200_with_photo_data_for_valid_done_session` |
| hours_remaining positif | 200 | `hours_remaining_is_positive_for_valid_link` |
| Photos array kosong | 200 | `returns_photos_as_empty_array_if_no_photos` |
| final_image_url null | 200 | `returns_null_final_image_url_if_not_set` |
| Link expired | 410 | `returns_410_when_share_link_expired` |
| Response expired_at | 410 | `returns_410_expired_contains_expired_at_field` |
| hours_remaining = 0 | model | `hours_remaining_is_zero_for_expired_link` |
| DONE tanpa expires_at | 410 | `returns_410_when_done_but_no_share_link_expires_at` |
| Token tidak ditemukan | 404 | `returns_404_for_unknown_token` |
| Token tidak ada | 404 | `returns_404_for_empty_like_token` |
| ACTIVE session | 202 | `returns_202_for_active_session` |
| CAPTURING session | 202 | `returns_202_for_capturing_session` |
| DECORATING session | 202 | `returns_202_for_decorating_session` |
| Response 202 structure | 202 | `in_progress_response_contains_message` |
| CANCELLED session | 410 | `returns_410_unavailable_for_cancelled_session` |
| EXPIRED session | 410 | `returns_410_unavailable_for_expired_status_session` |
| PENDING session | 410 | `returns_410_unavailable_for_pending_session` |
| isShareLinkValid true | model | `is_share_link_valid_returns_true_for_valid_done_session` |
| isShareLinkValid false | model | `is_share_link_valid_returns_false_when_expired` |
| isShareLinkValid null | model | `is_share_link_valid_returns_false_when_expires_at_null` |
| isShareLinkExpired true | model | `is_share_link_expired_returns_true_when_expired` |
| isShareLinkExpired false | model | `is_share_link_expired_returns_false_for_active_link` |
| activateShareLink 24h | model | `activate_share_link_sets_expires_at_24_hours_after_completed_at` |
| activateShareLink custom | model | `activate_share_link_uses_custom_hours` |
| transitionTo DONE | model | `transition_to_done_auto_sets_share_link_expires_at` |
| Public endpoint | 200 | `endpoint_is_public_no_auth_required` |
| Multiple tokens isolasi | 200 | `share_token_from_different_session_returns_correct_data` |

---

## Catatan Keamanan

- Token 32 karakter random → ruang kemungkinan `62^32` ≈ `2^190` (tidak bisa brute-force)
- 404 dikembalikan untuk token tidak dikenal (bukan 410) → tidak bocorkan apakah token pernah ada
- TTL 24 jam dipilih untuk UX — cukup bagi pengunjung download foto hari yang sama
- Tidak ada rate limiting di endpoint ini (pertimbangkan tambahkan di masa mendatang)

