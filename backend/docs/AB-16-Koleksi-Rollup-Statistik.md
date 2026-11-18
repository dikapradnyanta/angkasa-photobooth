# AB-16 — Koleksi Rollup Statistik (Per Jam & Per Preset Harian) + Update Saat Status Sesi Berubah

## Ringkasan

Task ini mengimplementasikan sistem rollup statistik harian untuk AngkasaBooth.
Setiap kali status sesi berubah, statistik agregat (`daily_stats`) diperbarui secara **idempoten**
via event-listener pattern — tidak ada aggregation pipeline real-time per request.

> **Catatan:** Task ini ditandai "opsional di beta". Implementasi menggunakan strategi **full recompute**
> (bukan incremental) untuk menjamin idempoten dan kemudahan debug selama fase beta.

---

## Arsitektur

```
SessionController::updateStatus() / destroy()
    │
    ├─ dispatch SessionStatusChanged($session, $oldStatus, $newStatus)
    │
    └─► UpdateDailyStatOnStatusChange::handle()
            │
            ├─ Query semua sesi hari itu (kiosk yang sama)
            ├─ Query semua payment PAID hari itu (kiosk yang sama)
            ├─ Hitung hourly[00–23], by_preset, totals
            └─ DailyStat::updateOrCreate() ← idempoten upsert
```

---

## Files Created/Modified

| File | Keterangan |
|------|-----------|
| `app/Models/DailyStat.php` | Model koleksi `daily_stats` |
| `app/Events/SessionStatusChanged.php` | Event saat status sesi berubah |
| `app/Listeners/UpdateDailyStatOnStatusChange.php` | Listener: recompute daily_stats |
| `app/Providers/AppServiceProvider.php` | Daftarkan event→listener mapping |
| `app/Http/Controllers/Admin/SessionController.php` | Dispatch event di `updateStatus()` & `destroy()` |
| `tests/Feature/Admin/DailyStatRollupTest.php` | 20 feature tests |

---

## Koleksi MongoDB: `daily_stats`

### Skema Dokumen

```json
{
  "_id": "ObjectId",
  "date": "2026-11-17",
  "kiosk_id": "kiosk-001",
  "hourly": {
    "00": { "sessions": 0, "completed": 0, "revenue_idr": 0 },
    "01": { "sessions": 0, "completed": 0, "revenue_idr": 0 },
    ...
    "23": { "sessions": 2, "completed": 1, "revenue_idr": 100000 }
  },
  "by_preset": {
    "<preset_id>": {
      "sessions": 5,
      "completed": 3,
      "revenue_idr": 150000
    }
  },
  "totals": {
    "sessions": 12,
    "completed": 8,
    "revenue_idr": 400000
  },
  "updated_at": "ISODate"
}
```

### Index yang Direkomendasikan

```javascript
// Unique compound index agar upsert aman
db.daily_stats.createIndex({ date: 1, kiosk_id: 1 }, { unique: true })
```

---

## Event: `SessionStatusChanged`

```php
// Di-dispatch dari SessionController setelah session.save()
SessionStatusChanged::dispatch($session, $oldStatus, $newStatus);
```

**Properties:**
| Property | Tipe | Deskripsi |
|----------|------|-----------|
| `$session` | `Session` | Model sesi yang baru berubah (sudah di-save) |
| `$oldStatus` | `string` | Status sebelum transisi |
| `$newStatus` | `string` | Status setelah transisi |

---

## Listener: `UpdateDailyStatOnStatusChange`

### Strategi: Full Recompute

Setiap panggilan `handle()`:
1. Ambil **semua sesi** hari WIB untuk kiosk → hitung ulang `hourly` + `by_preset`
2. Ambil **semua payment PAID** hari WIB untuk kiosk → hitung ulang `revenue_idr`
3. `DailyStat::updateOrCreate(date, kiosk_id, ...)` → **upsert idempoten**

**Mengapa full recompute?**
- Idempoten by design: panggilan berulang tidak menyebabkan double-count
- Mudah di-debug: nilai selalu konsisten dengan data mentah
- Aman untuk beta (volume kecil per kiosk per hari)
- Upgrade path: ganti dengan incremental update saat volume besar

### Logika Penghitungan

```
hourly[jam_WIB_created_at].sessions++          ← dari sesi
hourly[jam_WIB_created_at].completed++          ← jika status == DONE
hourly[jam_WIB_paid_at].revenue_idr += amount  ← dari payment PAID

by_preset[preset_id].sessions++
by_preset[preset_id].completed++                ← jika status == DONE
by_preset[preset_id].revenue_idr += amount      ← dari payment PAID terkait sesi

totals.sessions  = count(all sessions)
totals.completed = count(sessions where status == DONE)
totals.revenue_idr = sum(payments.amount_idr where status == PAID)
```

> **WIB (Asia/Jakarta, UTC+7):** Semua grouping jam menggunakan zona waktu WIB.
> Data tersimpan UTC di MongoDB, dikonversi saat listener berjalan via Carbon.

---

## Model: `DailyStat`

```php
// Cari atau buat dokumen untuk hari + kiosk (idempoten)
$stat = DailyStat::findOrCreateForDay('2026-11-17', 'kiosk-001');

// Template hourly kosong (24 slot)
$hourly = DailyStat::emptyHourly();
// ['00' => [sessions:0, completed:0, revenue_idr:0], ..., '23' => [...]]
```

---

## Idempoten

Jaminan idempoten berlapis:
1. **Full recompute** — listener tidak incremental, selalu hitung dari data mentah
2. **`updateOrCreate`** — MongoDB upsert berdasarkan `(date, kiosk_id)`, tidak pernah insert ganda
3. **Filter payment PAID** — hanya transaksi yang benar-benar selesai masuk revenue

---

## Test Coverage

20 feature tests di `tests/Feature/Admin/DailyStatRollupTest.php`:

| Grup | Test | Deskripsi |
|------|------|-----------|
| A. Event | `event_dispatched_on_update_status` | Event di-dispatch saat updateStatus |
| A. Event | `event_dispatched_on_destroy` | Event di-dispatch saat cancel (destroy) |
| A. Event | `event_has_correct_old_and_new_status` | oldStatus & newStatus benar |
| B. Dokumen | `listener_creates_daily_stat_document` | Dokumen daily_stats terbuat |
| B. Dokumen | `daily_stat_has_24_hourly_slots` | 24 slot jam tersedia |
| B. Dokumen | `totals_calculated_correctly` | Totals sesi + completed + revenue |
| C. Hourly | `session_counted_in_correct_wib_hour_slot` | Sesi masuk slot jam WIB yang benar |
| C. Hourly | `completed_only_counted_for_done_status` | Hanya DONE yang dihitung completed |
| C. Hourly | `revenue_counted_at_paid_at_hour` | Revenue di slot jam paid_at |
| D. By Preset | `sessions_grouped_by_preset_id` | Sesi dikelompokkan per preset |
| D. By Preset | `revenue_per_preset_calculated_correctly` | Revenue per preset benar |
| D. By Preset | `completed_count_in_by_preset_matches_done_sessions` | completed per preset benar |
| E. Idempoten | `listener_is_idempotent_called_twice` | 2x panggil → tidak double-count |
| E. Idempoten | `upsert_does_not_duplicate_document` | 3x panggil → 1 dokumen |
| F. Isolasi | `other_kiosk_sessions_not_included` | Kiosk lain tidak masuk |
| G. Unit | `empty_hourly_has_correct_structure` | emptyHourly() 24 slot benar |
| G. Unit | `find_or_create_for_day_is_idempotent` | findOrCreateForDay idempoten |
| G. Unit | `unpaid_sessions_have_zero_revenue` | PENDING payment tidak masuk |
| G. Unit | `multiple_payments_same_day_summed_in_totals` | 2 payment → dijumlah |
| G. Unit | `midnight_boundary_wib_session_in_correct_day` | WIB midnight boundary benar |

---

## Upgrade Path (Post-Beta)

Saat volume besar, ganti strategi full recompute dengan:
1. **Incremental update** via `$inc` MongoDB operator
2. **Queue job** (ShouldQueue) agar listener tidak memblok request
3. **Dedicated index** `{ date: 1, kiosk_id: 1 }` unique compound

---

*Dibuat: 2026-11-17 | Task: AB-16 | Backend: Laravel 11 + MongoDB Atlas*
