# AB-21 — API Pengaturan (target sesi harian dan setting admin)

**Tanggal implementasi:** 17 November 2026  
**Author:** Backend AngkasaBooth  
**Branch:** `feature/ab-21-settings-api`

---

## Ringkasan

API pengaturan sistem untuk admin dashboard. Menyediakan CRUD penuh atas koleksi `settings` — key-value store untuk konfigurasi dinamis tanpa perlu deploy ulang.

Contoh penggunaan utama: `dashboard.daily_session_target` (INT, default 120) digunakan oleh dashboard untuk menampilkan indikator progress sesi harian.

---

## Endpoints

| Method | URL | Fungsi |
|--------|-----|--------|
| `GET` | `/api/admin/settings` | List semua settings |
| `GET` | `/api/admin/settings/{key}` | Detail setting by key |
| `PUT` | `/api/admin/settings/{key}` | Buat atau update setting (upsert) |
| `DELETE` | `/api/admin/settings/{key}` | Hapus setting by key |

**Auth:** `Bearer {token}` (Sanctum, role: admin)

---

## Format Key

Key menggunakan dot-notation: `{namespace}.{name}`

- Contoh: `dashboard.daily_session_target`, `system.maintenance_mode`, `payment.midtrans_env`
- Karakter yang diizinkan: huruf, angka, titik (`.`), underscore (`_`), strip (`-`)
- Bersifat case-sensitive

---

## Tipe Nilai

| Type | Deskripsi | Contoh |
|------|-----------|--------|
| `STRING` | Teks (default) | `"sandbox"`, `"production"` |
| `INT` | Bilangan bulat | `120`, `300` |
| `BOOL` | Boolean | `true`, `false` |
| `JSON` | Object/Array | `{"key": "val"}`, `[1, 2, 3]` |

Nilai dikembalikan sudah di-cast ke tipe yang sesuai di response JSON.

---

## GET /api/admin/settings

**Query Params:**

| Param | Tipe | Keterangan |
|-------|------|-----------|
| `is_public` | boolean | Filter setting publik (dapat diakses kiosk tanpa auth) |

**Response (200):**

```json
{
  "data": [
    {
      "key": "dashboard.daily_session_target",
      "value": 120,
      "type": "INT",
      "description": "Target sesi harian untuk indikator progress",
      "is_public": false,
      "updated_at": "2026-11-17T10:00:00+00:00"
    }
  ]
}
```

Data diurutkan berdasarkan `key` ASC.

---

## GET /api/admin/settings/{key}

**Response (200):**

```json
{
  "data": {
    "key": "dashboard.daily_session_target",
    "value": 120,
    "type": "INT",
    "description": "Target sesi harian",
    "is_public": false,
    "updated_at": "2026-11-17T10:00:00+00:00"
  }
}
```

**Error (404):**

```json
{
  "error": {
    "code": "SETTING_NOT_FOUND",
    "message": "Setting dengan key 'x.y.z' tidak ditemukan."
  }
}
```

---

## PUT /api/admin/settings/{key}

**Body (JSON):**

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| `value` | mixed | ✅ | Nilai baru |
| `type` | string | ❌ | `STRING\|INT\|BOOL\|JSON` (default: `STRING`) |
| `description` | string | ❌ | Keterangan untuk admin (max 500 char) |
| `is_public` | boolean | ❌ | Dapat diakses kiosk tanpa auth |

**Response (201 — dibuat baru):**

```json
{
  "data": {
    "key": "dashboard.daily_session_target",
    "value": 120,
    "type": "INT",
    "description": "Target sesi harian",
    "is_public": false,
    "updated_at": "2026-11-17T10:00:00+00:00"
  },
  "message": "Setting 'dashboard.daily_session_target' berhasil dibuat."
}
```

**Response (200 — diperbarui):**

```json
{
  "data": { ... },
  "message": "Setting 'dashboard.daily_session_target' berhasil diperbarui."
}
```

---

## DELETE /api/admin/settings/{key}

**Response (200):**

```json
{
  "message": "Setting 'dashboard.daily_session_target' berhasil dihapus."
}
```

---

## Setting Keys yang Dipakai Sistem

| Key | Type | Default | Digunakan Oleh |
|-----|------|---------|---------------|
| `dashboard.daily_session_target` | INT | `120` | Dashboard — progress bar target harian |
| `system.maintenance_mode` | BOOL | `false` | Kiosk — mode maintenance |
| `payment.midtrans_env` | STRING | `"sandbox"` | Payment service |
| `session.default_duration` | INT | `300` | Sesi — durasi default (detik) |
| `ui.booth_idle_timeout` | INT | `60` | Kiosk — timeout idle (detik) |

---

## File yang Dibuat / Dimodifikasi

| File | Keterangan |
|------|-----------|
| `app/Http/Controllers/Admin/SettingController.php` | Controller baru (index, show, upsert, destroy) |
| `routes/api.php` | Tambah 4 routes settings |
| `tests/Feature/Admin/SettingTest.php` | Test suite |
| `docs/AB-21-API-Pengaturan.md` | Dokumentasi ini |

> Model `Setting.php`, Factory `SettingFactory.php` sudah ada sebelumnya — tidak dimodifikasi.

---

## Test Coverage

22 tests, semua PASS.

| Kategori | Test |
|----------|------|
| **List** | 200 + struktur, DB kosong → `[]`, urutan key ASC, filter is_public |
| **Show** | Ambil by key, 404 key tidak ada |
| **Upsert** | 201 baru, 200 update (tidak duplikat), validasi `value` required, validasi `type` invalid, key invalid, cast BOOL, cast STRING, default type STRING |
| **Delete** | Berhasil hapus, 404 key tidak ada |
| **Type casting** | INT → `int`, BOOL → `bool` di response |
| **Auth** | 401 tanpa token, 403 non-admin |
