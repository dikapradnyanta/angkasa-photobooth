# AB-18 — Endpoint Tren Sesi & Pendapatan

> **Tanggal implementasi:** 17 November 2026
> **Engineer:** Dewa Gede Dhalem Keshananda

---

## Ringkasan

Endpoint analitik tren untuk dashboard admin. Menyediakan dua jenis data dalam satu request:

1. **`time_series`** — grafik sesi & pendapatan per periode (harian/mingguan/bulanan)
2. **`peak_hours`** — heatmap jam puncak (0–23 WIB), berapa sesi per jam dalam rentang tanggal

---

## Endpoint

```
GET /api/admin/dashboard/trend
```

**Auth:** `Bearer <sanctum-token>` (admin)

### Query Parameters

| Parameter     | Wajib | Tipe   | Validasi                        | Default                              |
|---------------|:-----:|--------|---------------------------------|--------------------------------------|
| `granularity` | ✅    | string | `daily` \| `weekly` \| `monthly` | —                                    |
| `date_from`   | ❌    | string | format `YYYY-MM-DD`             | 30 hari lalu (daily) / 12 minggu / 12 bulan |
| `date_to`     | ❌    | string | format `YYYY-MM-DD`, ≥ date_from | Hari ini                             |
| `kiosk_id`    | ❌    | string | —                               | Semua kiosk                          |

---

## Response Sukses (200)

```json
{
  "data": {
    "granularity": "daily",
    "date_from": "2026-10-18",
    "date_to": "2026-11-17",
    "kiosk_id": null,
    "time_series": [
      {
        "period": "2026-10-18",
        "sessions": 12,
        "completed": 9,
        "revenue_idr": 450000
      },
      {
        "period": "2026-10-19",
        "sessions": 0,
        "completed": 0,
        "revenue_idr": 0
      }
    ],
    "peak_hours": [
      { "hour": 0, "sessions": 0 },
      { "hour": 1, "sessions": 0 },
      { "hour": 10, "sessions": 45 },
      { "hour": 17, "sessions": 78 },
      { "hour": 23, "sessions": 3 }
    ]
  }
}
```

### Format label `period` per granularity

| Granularity | Format          | Contoh        |
|-------------|-----------------|---------------|
| `daily`     | `YYYY-MM-DD`    | `2026-11-17`  |
| `weekly`    | `YYYY-WNN`      | `2026-W47`    |
| `monthly`   | `YYYY-MM`       | `2026-11`     |

---

## Response Error (422)

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data yang dikirim tidak valid.",
    "fields": {
      "granularity": ["Parameter granularity wajib diisi (daily, weekly, atau monthly)."]
    }
  }
}
```

---

## Arsitektur

### File yang Dibuat / Diubah

| File | Keterangan |
|------|------------|
| `app/Http/Controllers/Admin/TrendController.php` | Controller utama, agregasi MongoDB |
| `app/Http/Requests/Admin/TrendRequest.php` | Validasi parameter |
| `routes/api.php` | Route `GET dashboard/trend` ditambahkan |
| `tests/Feature/Admin/DashboardTrendTest.php` | 20 test cases |
| `docs/AB-18-Endpoint-Tren-Sesi-Pendapatan.md` | Dokumen ini |

### Alur Agregasi

```
Request → TrendRequest (validasi) → TrendController::index()
  ├── buildTimeSeries()
  │     ├── Session::aggregate() — group by period (WIB timezone)
  │     ├── Payment::aggregate() — group by paid_at period (PAID only)
  │     └── generatePeriods()   — isi gap dengan 0
  └── buildPeakHours()
        └── Session::aggregate() — group by $hour (WIB timezone)
```

### Catatan Teknis

- **Timezone:** Semua grouping dikonversi ke `Asia/Jakarta` (WIB, UTC+7) di level agregasi MongoDB via `$dateToString` + `timezone` parameter. Data tetap disimpan UTC.
- **Weekly label:** Menggunakan ISO week (`%G-W%V` di MongoDB, `o-WW` di PHP Carbon) — minggu dimulai Senin, tahun ISO mungkin berbeda untuk minggu pertama/terakhir.
- **Peak hours:** Menggunakan `$hour` aggregation operator MongoDB dengan timezone WIB. Selalu menghasilkan 24 titik (0–23), jam tanpa sesi = 0.
- **Pendapatan:** Hanya dari `payments.status = 'PAID'`, dikelompokkan berdasarkan `paid_at` (bukan `created_at`).
- **Gap filling:** Semua periode dalam rentang tanggal selalu muncul di response (nilai 0 jika tidak ada data) — frontend tidak perlu handle missing keys.

---

## Contoh Request

### Daily — 7 hari terakhir, semua kiosk
```bash
curl -H "Authorization: Bearer <token>" \
  "https://api.angkasabooth.com/api/admin/dashboard/trend?granularity=daily"
```

### Monthly — Q4 2026, kiosk tertentu
```bash
curl -H "Authorization: Bearer <token>" \
  "https://api.angkasabooth.com/api/admin/dashboard/trend?granularity=monthly&date_from=2026-10-01&date_to=2026-12-31&kiosk_id=kiosk-abc123"
```

---

## Test Coverage

| Skenario | Test Method |
|----------|-------------|
| 422 jika granularity tidak diisi | `rejects_missing_granularity` |
| 422 jika granularity tidak valid | `rejects_invalid_granularity` |
| 422 jika format tanggal salah | `rejects_invalid_date_format` |
| 422 jika date_to < date_from | `rejects_date_to_before_date_from` |
| Struktur response daily | `returns_correct_structure_for_daily` |
| Struktur response weekly | `returns_correct_structure_for_weekly` |
| Struktur response monthly | `returns_correct_structure_for_monthly` |
| Peak hours selalu 24 entri | `peak_hours_always_has_24_entries` |
| Hitung sesi per hari dengan benar | `counts_sessions_correctly_per_day` |
| Hitung completed session terpisah | `counts_completed_sessions_separately` |
| Pendapatan hanya dari PAID | `revenue_counts_only_paid_payments` |
| Exclude sesi di luar range | `excludes_sessions_outside_date_range` |
| Isi 0 untuk periode kosong | `fills_zero_for_periods_with_no_data` |
| Grouping monthly benar | `groups_correctly_for_monthly_granularity` |
| Peak hours per jam (timezone WIB) | `peak_hours_counts_sessions_per_hour` |
| Peak hours semua 0 jika kosong | `peak_hours_returns_zero_for_all_hours_when_no_data` |
| Filter kiosk_id (time series) | `filters_by_kiosk_id` |
| Filter kiosk_id (peak hours) | `kiosk_filter_also_applies_to_peak_hours` |
| Auth: 401 tanpa token | `requires_authentication` |
| 200 jika DB kosong | `returns_200_for_empty_database` |
