# AB-17 — Endpoint Dashboard Summary (3 Kartu Statistik)

## Ringkasan

Endpoint ini menyediakan tiga kartu statistik untuk halaman dashboard admin AngkasaBooth:
snapshot harian sesi, pendapatan, dan tingkat penyelesaian sesi — beserta delta dibandingkan
hari sebelumnya (window jam yang sama).

---

## Endpoint

```
GET /api/admin/dashboard/summary
```

**Auth:** Bearer token (Sanctum) + role admin  
**Method:** GET

---

## Query Parameters

| Parameter  | Tipe   | Wajib | Deskripsi |
|------------|--------|-------|-----------|
| `date`     | string | Tidak | Tanggal referensi format `YYYY-MM-DD`. Default: hari ini (mode live). |
| `kiosk_id` | string | Tidak | Filter data hanya dari kiosk tertentu. |

**Catatan mode:**
- **Live mode** (`date` tidak diisi): menghitung sesi/pendapatan dari `00:00` s.d. sekarang WIB. Delta dibanding kemarin pada jam yang sama.
- **Historis mode** (`date` diisi): menghitung hari itu penuh (`00:00–23:59`). Delta dibanding hari sebelumnya penuh.

---

## Response Sukses — 200 OK

```json
{
  "data": {
    "date": "2026-11-17",
    "kiosk_id": null,
    "is_live": true,
    "as_of": "2026-11-17T11:30:00+07:00",
    "sesi": {
      "total": 12,
      "delta_pct": 20.0,
      "target": 50,
      "target_achieved_pct": 24.0
    },
    "pendapatan": {
      "total_idr": 600000,
      "delta_pct": -5.3,
      "avg_per_session": 50000,
      "qris_share_pct": 75.0
    },
    "selesai": {
      "selesai": 10,
      "batal_bayar": 2,
      "rate_pct": 83.3,
      "delta_pct": 5.5
    }
  }
}
```

### Penjelasan Field

#### `sesi` — Kartu 1: Total Sesi
| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `total` | int | Jumlah sesi dibuat hari ini |
| `delta_pct` | float\|null | Perubahan % vs kemarin. `null` jika kemarin = 0 |
| `target` | int | Target sesi harian (dari config `angkasa.daily_session_target`, default 50) |
| `target_achieved_pct` | float\|null | Persentase pencapaian target. `null` jika target = 0 |

#### `pendapatan` — Kartu 2: Total Pendapatan
| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `total_idr` | int | Total revenue dari Payment `PAID` (rupiah) |
| `delta_pct` | float\|null | Perubahan % vs kemarin. `null` jika kemarin = 0 |
| `avg_per_session` | int | Rata-rata revenue per transaksi PAID (rupiah) |
| `qris_share_pct` | float | Proporsi revenue dari metode QRIS (%) |

#### `selesai` — Kartu 3: Sesi Selesai
| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `selesai` | int | Jumlah sesi dengan status `DONE` |
| `batal_bayar` | int | Sesi `CANCELLED` + `EXPIRED` |
| `rate_pct` | float | Completion rate = `selesai / total * 100` |
| `delta_pct` | float | Selisih completion rate vs kemarin (poin persentase) |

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
      "date": ["Format tanggal harus YYYY-MM-DD."]
    }
  }
}
```

---

## Logika Bisnis

### Delta Persentase
```
delta_pct = (hari_ini - kemarin) / kemarin * 100
```
- `null` jika `kemarin = 0` dan `hari_ini = 0`
- `100.0` jika `kemarin = 0` dan `hari_ini > 0` (pertumbuhan dari nol)

### Completion Rate
```
rate_pct = done_sessions / total_sessions * 100
```
- `0.0` jika tidak ada sesi

### Delta Completion Rate
Dihitung sebagai **selisih poin persentase** (bukan persentase dari persentase):
```
delta_pct (selesai) = rate_pct_hari_ini - rate_pct_kemarin
```
Misal: kemarin 60%, hari ini 65% → `delta_pct = +5.0` (poin)

### QRIS Share
```
qris_share_pct = qris_revenue / total_revenue * 100
```
- `0.0` jika tidak ada revenue

---

## Arsitektur

### Files

| File | Keterangan |
|------|-----------|
| `app/Http/Controllers/Admin/SummaryController.php` | Controller utama AB-17 |
| `app/Http/Requests/Admin/SummaryRequest.php` | Form request validasi |
| `routes/api.php` | Route `GET admin/dashboard/summary` |
| `tests/Feature/Admin/DashboardSummaryTest.php` | 20 feature test |

### MongoDB Aggregation

Controller menggunakan **dua pipeline** per request (hari ini + kemarin):

1. **Session pipeline** — koleksi `photo_sessions`:
   - Match `created_at` dalam rentang
   - Group dan hitung `total`, `done`, `cancelled`, `expired`

2. **Payment pipeline** — koleksi `payments`:
   - Match `paid_at` dalam rentang + `status = PAID`
   - Group dan hitung `total_revenue`, `qris_revenue`, `paid_count`

Total: **4 agregasi** per request (2 hari × 2 pipeline).

---

## Contoh Request

### Live (default)
```bash
curl -H "Authorization: Bearer {token}" \
  https://api.angkasabooth.com/api/admin/dashboard/summary
```

### Historis dengan filter kiosk
```bash
curl -H "Authorization: Bearer {token}" \
  "https://api.angkasabooth.com/api/admin/dashboard/summary?date=2026-11-15&kiosk_id=kiosk-001"
```

---

## Test Coverage

20 feature tests di `tests/Feature/Admin/DashboardSummaryTest.php`:

| Grup | Test | Deskripsi |
|------|------|-----------|
| A. Validasi | `rejects_invalid_date_format` | 422 jika format date salah |
| B. Struktur | `returns_200_with_correct_structure` | Semua key ada |
| B. Struktur | `returns_correct_date_in_response` | Field date & is_live benar |
| C. Akurasi | `counts_sessions_correctly` | Hitung sesi benar |
| C. Akurasi | `counts_only_paid_revenue` | Hanya PAID yang dihitung |
| C. Akurasi | `calculates_qris_share_pct_correctly` | QRIS 60%, CASH 40% → 60% |
| C. Akurasi | `calculates_avg_per_session_correctly` | Avg 2 transaksi |
| C. Akurasi | `calculates_completion_rate_correctly` | 2 DONE / 4 total = 50% |
| C. Akurasi | `batal_bayar_includes_cancelled_and_expired` | CANCELLED + EXPIRED |
| C. Akurasi | `calculates_session_delta_pct_correctly` | 2→4 = +100% |
| C. Akurasi | `filters_by_kiosk_id` | Filter sesi per kiosk |
| D. Edge | `returns_zeros_when_no_data` | Semua 0 |
| D. Edge | `delta_pct_is_null_when_no_data_yesterday` | Kemarin 0 → delta 100% |
| D. Edge | `delta_pct_is_null_when_both_days_empty` | Keduanya 0 → null |
| D. Edge | `rate_pct_is_100_when_all_done` | Semua DONE → 100% |
| D. Edge | `target_achieved_pct_calculated_correctly` | 25/50 → 50% |
| D. Edge | `without_date_param_returns_live_mode` | is_live = true |
| D. Edge | `kiosk_filter_isolates_payment_data` | Filter payment per kiosk |
| E. Auth | `requires_authentication` | 401 tanpa token |
| E. Auth | `rejects_non_admin_user` | 403 bukan admin |

---

*Dibuat: 2026-11-17 | Task: AB-17 | Backend: Laravel 11 + MongoDB Atlas*
