# AB-20 — Endpoint Daftar Sesi dengan Cursor Pagination

**Tanggal implementasi:** 17 November 2026  
**Author:** Backend AngkasaBooth  
**Branch:** `feature/ab-20-session-list-cursor`

---

## Ringkasan

Endpoint ini menyediakan daftar sesi foto dengan **cursor pagination** yang efisien untuk tampilan "Sesi Terbaru & Riwayat" di dashboard admin. Setiap item menampilkan kolom: kode tampil, waktu, preset, nominal, metode bayar, dan status.

Berbeda dengan offset pagination (yang digunakan di `GET /api/admin/sessions`), cursor pagination menggunakan `_id` MongoDB sebagai titik patokan — cocok untuk feed real-time yang terus bertambah tanpa risiko halaman loncat atau duplikat.

---

## Endpoint

```
GET /api/admin/sessions/list
```

**Auth:** `Bearer {token}` (Sanctum, role: admin)

---

## Query Parameters

| Parameter   | Tipe   | Default       | Validasi                                                                 |
|-------------|--------|---------------|-------------------------------------------------------------------------|
| `limit`     | int    | `15`          | Di-cap 1–100 (nilai di luar range di-clamp, bukan error)               |
| `cursor`    | string | –             | Opaque token base64 dari `_id` item terakhir                            |
| `sort`      | string | `-created_at` | `created_at` (ASC) atau `-created_at` (DESC, default terbaru dulu)      |
| `status`    | string | –             | `PENDING`, `ACTIVE`, `CAPTURING`, `DECORATING`, `DONE`, `EXPIRED`, `CANCELLED` |
| `preset_id` | string | –             | Filter berdasarkan preset_id sesi                                        |
| `kiosk_id`  | string | –             | Filter berdasarkan kiosk_id sesi                                         |

---

## Response Format

### Sukses (200 OK)

```json
{
  "data": [
    {
      "id": "6afb000000000000000001",
      "kode_tampil": "AK-8924",
      "status": "DONE",
      "kiosk_id": "kiosk-lobby-01",
      "preset": {
        "id": "preset-id-hex",
        "name": "Paket Classic 4-Frame"
      },
      "amount_idr": 50000,
      "payment": {
        "id": "payment-id-hex",
        "method": "QRIS",
        "status": "PAID",
        "amount_idr": 50000
      },
      "created_at": "2026-11-17T10:30:00+00:00",
      "started_at": "2026-11-17T10:30:15+00:00",
      "completed_at": "2026-11-17T10:35:42+00:00",
      "is_terminal": true
    }
  ],
  "meta": {
    "limit": 15,
    "has_more": true,
    "next_cursor": "NmFmYjAwMDAwMDAwMDAwMDAwMDAwMQ==",
    "sort": "-created_at"
  }
}
```

### Field `payment` = `null`

Ketika sesi belum memiliki pembayaran (misalnya status masih `PENDING`).

### Field `preset.name` = `"(Preset dihapus)"`

Ketika preset sudah dihapus dari sistem; sesi tetap tampil dengan fallback ini.

---

## Mekanisme Cursor Pagination

```
Halaman 1:  GET /api/admin/sessions/list?limit=15
            → meta.next_cursor = "NmFmYjAwMD..."
            → meta.has_more = true

Halaman 2:  GET /api/admin/sessions/list?limit=15&cursor=NmFmYjAwMD...
            → meta.next_cursor = "..." (atau null jika sudah habis)
            → meta.has_more = false
```

**Cara kerja internal:**

1. `cursor` di-decode dari base64 → mendapatkan string hex `_id` MongoDB.
2. Query diterapkan: `WHERE _id < cursor` (sort DESC) atau `WHERE _id > cursor` (sort ASC).
3. `limit + 1` dokumen diambil — jika count > limit, berarti `has_more = true`.
4. Item ke-(limit+1) dibuang; `_id` item terakhir di-encode ulang ke base64 → `next_cursor`.

**Mengapa `_id` sebagai cursor?**

MongoDB ObjectId bersifat monotonically increasing (berisi timestamp 4-byte di awal), sehingga urutan `_id` = urutan insertion time. Aman dipakai sebagai keyset cursor tanpa index tambahan.

---

## kode_tampil

Format: `AK-{session_number}`

- `session_number` adalah integer yang dihasilkan dari counter atomik (koleksi `counters`) saat sesi dibuat.
- Contoh: `AK-8924`, `AK-1`, `AK-10042`
- Bukan pengganti `_id`; hanya untuk tampilan UI agar mudah dibaca pengguna.

---

## Contoh Request

### Ambil sesi terbaru (default)

```bash
curl -X GET "https://api.angkasabooth.com/api/admin/sessions/list" \
  -H "Authorization: Bearer {token}"
```

### Halaman berikutnya

```bash
curl -X GET "https://api.angkasabooth.com/api/admin/sessions/list?cursor=NmFmYjAwMD...&limit=15" \
  -H "Authorization: Bearer {token}"
```

### Filter sesi DONE + preset tertentu

```bash
curl -X GET "https://api.angkasabooth.com/api/admin/sessions/list?status=DONE&preset_id=abc123&limit=10" \
  -H "Authorization: Bearer {token}"
```

### Urutan terlama dulu (riwayat)

```bash
curl -X GET "https://api.angkasabooth.com/api/admin/sessions/list?sort=created_at&limit=20" \
  -H "Authorization: Bearer {token}"
```

---

## File yang Dimodifikasi / Dibuat

| File | Keterangan |
|------|-----------|
| `app/Http/Controllers/Admin/SessionController.php` | Tambah method `listCursor()` (baris ~110–226) |
| `routes/api.php` | Tambah route `GET sessions/list` **di atas** `sessions/{id}` |
| `tests/Feature/Admin/SessionListCursorTest.php` | 22 test cases |
| `docs/AB-20-Endpoint-Daftar-Sesi-Cursor.md` | Dokumentasi ini |

---

## Test Coverage

22 tests, 74 assertions — semua PASS.

| Kategori | Test |
|----------|------|
| **Validasi** | limit di-cap 100, sort invalid tidak crash |
| **Struktur** | 200 + struktur data/meta, field wajib ada, DB kosong → `[]` |
| **kode_tampil** | Format `AK-{number}` benar |
| **Pagination** | limit restriktif, `has_more=true` saat ada lebih, cursor base64, halaman 2 tidak overlap halaman 1, `next_cursor=null` saat habis, cursor invalid diabaikan |
| **Sort** | Default DESC (terbaru dulu), ASC (terlama dulu) |
| **Filter** | status, preset_id, kiosk_id |
| **Data** | payment info saat ada, payment null saat tidak ada, preset name dari koleksi |
| **Auth** | 401 tanpa token, 403 non-admin |

---

## Catatan Teknis

- Route `sessions/list` **harus** didaftarkan sebelum `sessions/{id}` di `routes/api.php` agar Laravel tidak salah menangkap "list" sebagai parameter `{id}`.
- Cursor invalid (base64 tidak valid) diabaikan secara graceful — query tetap berjalan tanpa filter cursor.
- `payment` di-lookup via `Payment::whereIn('session_id', $sessionIds)` — satu query untuk semua item dalam halaman (tidak N+1).
- `preset` di-lookup via `Preset::whereIn('_id', $presetIds)` — satu query untuk semua item dalam halaman.
