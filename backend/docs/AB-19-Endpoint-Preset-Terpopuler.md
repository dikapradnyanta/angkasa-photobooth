# AB-19 — Endpoint Preset Terpopuler (Bulan Ini)

## Ringkasan

Endpoint ini mengembalikan daftar preset paling banyak digunakan dalam satu periode (minggu/bulan/tahun), diurutkan dari yang terbanyak sesinya. Cocok untuk kartu "Top Preset" di dashboard admin.

---

## Endpoint

```
GET /api/admin/dashboard/top-presets
```

**Auth:** Bearer token (Sanctum) + role admin  
**Method:** GET

---

## Query Parameters

| Parameter | Tipe    | Wajib | Default | Deskripsi |
|-----------|---------|-------|---------|-----------|
| `period`  | string  | Tidak | `month` | Rentang waktu: `week` \| `month` \| `year` |
| `limit`   | integer | Tidak | `4`     | Jumlah preset yang dikembalikan (1–20) |

---

## Response Sukses — 200 OK

```json
{
  "data": {
    "period": "month",
    "date_from": "2026-11-01",
    "date_to": "2026-11-30",
    "total_sessions": 48,
    "top_presets": [
      {
        "preset_id": "674abc123def456789",
        "name": "Paket Romantis 2 Orang",
        "description": "Strip 4 foto untuk berdua",
        "sessions": 20,
        "share_pct": 41.7
      },
      {
        "preset_id": "674abc123def456790",
        "name": "Paket Solo",
        "description": null,
        "sessions": 15,
        "share_pct": 31.2
      }
    ]
  }
}
```

### Penjelasan Field

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `period` | string | Period yang digunakan (`week`/`month`/`year`) |
| `date_from` | string | Tanggal awal periode (WIB, format `YYYY-MM-DD`) |
| `date_to` | string | Tanggal akhir periode (WIB, format `YYYY-MM-DD`) |
| `total_sessions` | int | Total semua sesi dalam periode |
| `top_presets` | array | List preset terpopuler, diurutkan descending |
| `top_presets[].preset_id` | string | ID preset |
| `top_presets[].name` | string | Nama preset (fallback `"(Preset dihapus)"` jika preset dihapus) |
| `top_presets[].description` | string\|null | Deskripsi preset |
| `top_presets[].sessions` | int | Jumlah sesi menggunakan preset ini dalam periode |
| `top_presets[].share_pct` | float | Proporsi dari total sesi (%) |

---

## Response Error

### 401 Unauthorized
```json
{ "message": "Unauthenticated." }
```

### 403 Forbidden
```json
{ "error": { "code": "FORBIDDEN", "message": "Akses ditolak." } }
```

### 422 Validation Error
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data tidak valid.",
    "fields": {
      "period": ["Period harus salah satu dari: week, month, year."]
    }
  }
}
```

---

## Logika Bisnis

### Rentang Periode

| Period | date_from | date_to |
|--------|-----------|---------|
| `week` | Senin minggu ini (00:00 WIB) | Minggu minggu ini (23:59 WIB) |
| `month` | Hari ke-1 bulan ini (00:00 WIB) | Hari terakhir bulan ini (23:59 WIB) |
| `year` | 1 Januari tahun ini (00:00 WIB) | 31 Desember tahun ini (23:59 WIB) |

### Share Percentage
```
share_pct = sessions_preset / total_sessions_periode * 100
```
- Dibulatkan 1 desimal
- `0.0` jika `total_sessions = 0`

### Penanganan Preset Dihapus
Jika `preset_id` di `photo_sessions` tidak ditemukan di koleksi `presets`, nama diganti dengan fallback `"(Preset dihapus)"` dan `description = null`. Data sesi tetap dihitung.

---

## Arsitektur

### Files

| File | Keterangan |
|------|-----------|
| `app/Http/Controllers/Admin/TopPresetsController.php` | Controller utama AB-19 |
| `app/Http/Requests/Admin/TopPresetsRequest.php` | Form request validasi |
| `routes/api.php` | Route `GET admin/dashboard/top-presets` |
| `tests/Feature/Admin/TopPresetsTest.php` | 20 feature tests |

### MongoDB Aggregation Pipeline

```javascript
db.photo_sessions.aggregate([
  { $match: { created_at: { $gte: fromMs, $lte: toMs } } },
  { $group: { _id: "$preset_id", sessions: { $sum: 1 } } },
  { $sort: { sessions: -1 } },
  { $limit: limit }
])
```

Setelah agregasi, preset details (`name`, `description`) di-fetch via `Preset::whereIn('_id', presetIds)` dan di-join di PHP.

---

## Contoh Request

```bash
# Top 4 preset bulan ini (default)
curl -H "Authorization: Bearer {token}" \
  https://api.angkasabooth.com/api/admin/dashboard/top-presets

# Top 10 preset tahun ini
curl -H "Authorization: Bearer {token}" \
  "https://api.angkasabooth.com/api/admin/dashboard/top-presets?period=year&limit=10"

# Top 3 preset minggu ini
curl -H "Authorization: Bearer {token}" \
  "https://api.angkasabooth.com/api/admin/dashboard/top-presets?period=week&limit=3"
```

---

## Test Coverage

20 feature tests di `tests/Feature/Admin/TopPresetsTest.php`:

| Grup | Test | Deskripsi |
|------|------|-----------|
| A. Validasi | `rejects_invalid_period` | 422 jika period bukan week/month/year |
| A. Validasi | `rejects_limit_below_minimum` | 422 jika limit < 1 |
| A. Validasi | `rejects_limit_above_maximum` | 422 jika limit > 20 |
| B. Struktur | `returns_200_with_correct_structure` | Semua key ada |
| B. Struktur | `each_item_has_required_fields` | Setiap item punya 5 field |
| C. Akurasi | `presets_sorted_by_sessions_descending` | Urutan terbanyak ke sedikit |
| C. Akurasi | `share_pct_calculated_correctly` | 3/4 = 75%, 1/4 = 25% |
| C. Akurasi | `only_sessions_in_period_counted` | Sesi bulan lalu tidak masuk |
| C. Akurasi | `limit_restricts_number_of_results` | Hanya N preset dikembalikan |
| C. Akurasi | `preset_name_fetched_from_presets_collection` | Nama dari koleksi presets |
| C. Akurasi | `deleted_preset_shows_fallback_name` | Fallback jika preset dihapus |
| D. Period | `default_period_is_month` | period = month jika tidak diisi |
| D. Period | `period_week_returns_correct_period` | period = week |
| D. Period | `period_year_returns_correct_period` | period = year |
| D. Period | `total_sessions_matches_sessions_in_period` | total_sessions akurat |
| E. Edge | `returns_empty_when_no_sessions` | Array kosong, total = 0 |
| E. Edge | `single_preset_has_100_share_pct` | 1 preset → 100% |
| E. Edge | `date_from_and_date_to_present_in_response` | Format tanggal benar |
| F. Auth | `requires_authentication` | 401 tanpa token |
| F. Auth | `rejects_non_admin_user` | 403 bukan admin |

---

*Dibuat: 2026-11-17 | Task: AB-19 | Backend: Laravel 11 + MongoDB Atlas*
