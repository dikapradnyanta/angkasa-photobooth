# AB-11 — API Preset: GET/POST/PUT/DELETE + Duplikat

## Ringkasan

API CRUD lengkap untuk manajemen preset (paket foto) di AngkasaBooth. Preset adalah template yang mendefinisikan jumlah foto, durasi sesi, harga, layout, dan filter yang tersedia. Semua endpoint hanya bisa diakses admin terautentikasi.

---

## Endpoint

| Method   | URL                                      | Aksi                                             |
|----------|------------------------------------------|--------------------------------------------------|
| `GET`    | `/api/admin/presets`                     | List preset (paginated, filter, search)          |
| `POST`   | `/api/admin/presets`                     | Buat preset baru                                 |
| `GET`    | `/api/admin/presets/{id}`                | Detail preset                                    |
| `PUT`    | `/api/admin/presets/{id}`                | Update preset (partial update didukung)          |
| `DELETE` | `/api/admin/presets/{id}`                | Hapus preset (hard delete)                       |
| `POST`   | `/api/admin/presets/{id}/duplicate`      | Duplikat preset (copy sebagai draft)             |

---

## File yang Ada

### 1. `app/Models/Preset.php`

Model MongoDB untuk preset paket foto.

**Fields:**

| Field              | Tipe      | Keterangan                                      |
|--------------------|-----------|-------------------------------------------------|
| `_id`              | ObjectId  | Auto-generated MongoDB ID                       |
| `name`             | `string`  | Nama paket (e.g., "2 Orang Strip")             |
| `slug`             | `string`  | URL-friendly identifier (unique)               |
| `description`      | `string?` | Deskripsi opsional                              |
| `price_idr`        | `integer` | Harga dalam rupiah (Int64)                      |
| `duration_sec`     | `integer` | Durasi sesi dalam detik                         |
| `photo_count`      | `integer` | Jumlah foto yang diambil                        |
| `layout`           | `array`   | `{columns, rows, orientation, frame_asset_id}` |
| `allowed_filters`  | `array`   | Array filter ID yang tersedia                   |
| `is_active`        | `boolean` | Default: `true`                                 |
| `sort_order`       | `integer` | Urutan tampil di UI                             |

### 2. `app/Http/Controllers/Admin/PresetController.php`

Controller lengkap dengan semua 6 endpoint.

**GET /api/admin/presets — Query Params:**
- `active=true|false` — filter berdasarkan status aktif
- `search=<keyword>` — cari berdasarkan nama (LIKE)
- `per_page=<n>` — jumlah per halaman (default: 15, max: 100)

**POST /api/admin/presets — Validasi:**
- `name` → required, max 100 char
- `price_idr` → required, integer, min 0, max 99999999
- `duration_sec` → required, integer, min 30, max 3600
- `photo_count` → required, integer, min 1, max 20
- `slug` → opsional, unik; jika tidak diisi, **auto-generate** dari `name` (dengan suffix `-1`, `-2` jika duplikat)
- `layout`, `allowed_filters` → array opsional
- `is_active`, `sort_order` → opsional

**PUT /api/admin/presets/{id} — Catatan:**
- Semua field **opsional** (partial update)
- Validasi slug unique menggunakan `ignore($preset->_id, '_id')` agar slug yang sama bisa dipertahankan

**DELETE /api/admin/presets/{id}:**
- Hard delete (dokumen dihapus permanen dari MongoDB)
- Kembalikan `204 No Content`

**POST /api/admin/presets/{id}/duplicate:**
- Salin semua field dari preset original
- `name` → `"<nama original> (Copy)"`
- `slug` → auto-generate unik dari `<nama original> Copy`
- `is_active` → `false` (dimulai sebagai draft)
- `sort_order` → `original.sort_order + 1`
- Duplikat berkali-kali menghasilkan slug berbeda (`-1`, `-2`, dst.)

---

## Response Format

### GET /api/admin/presets
```json
{
  "data": [
    {
      "_id": "...",
      "name": "2 Orang Strip",
      "slug": "2-orang-strip",
      "price_idr": 35000,
      "duration_sec": 90,
      "photo_count": 4,
      "layout": {"columns": 2, "rows": 2, "orientation": "portrait"},
      "allowed_filters": ["grayscale", "sepia"],
      "is_active": true,
      "sort_order": 1
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1
  }
}
```

### Error (404)
```json
{
  "error": {
    "code": "PRESET_NOT_FOUND",
    "message": "Preset tidak ditemukan."
  }
}
```

---

## Test Coverage

**File:** `tests/Feature/Admin/PresetManagementTest.php`

**28 tests — semua PASS**

| Group | Skenario | Jumlah Test |
|-------|----------|-------------|
| A. List | Empty, pagination, filter aktif, search, per_page cap | 5 |
| B. Buat | 201, auto-slug, slug unik, custom slug, price integer, layout+filter, DataProvider validasi 10 kasus | 7 |
| C. Detail | 200, 404 | 2 |
| D. Update | Valid 200, partial update, slug sama diperbolehkan, slug duplikat 422, 404 | 5 |
| E. Hapus | 204 + data hilang, 404 | 2 |
| F. Duplikat | 201, salin field, nama (Copy) + inactive, ID & slug unik, 404, duplikat 2x | 6 |
| G. Otorisasi | 401 semua endpoint | 1 |

---

## Cara Uji Manual

```bash
# List preset aktif
GET /api/admin/presets?active=true
Authorization: Bearer <token>

# Buat preset baru
POST /api/admin/presets
Authorization: Bearer <token>
Content-Type: application/json
{
  "name": "2 Orang Strip",
  "price_idr": 35000,
  "duration_sec": 90,
  "photo_count": 4,
  "layout": {"columns": 2, "rows": 2, "orientation": "portrait"}
}

# Update harga
PUT /api/admin/presets/{id}
{ "price_idr": 40000 }

# Duplikat sebagai draft
POST /api/admin/presets/{id}/duplicate

# Hapus
DELETE /api/admin/presets/{id}
# → 204 No Content
```

