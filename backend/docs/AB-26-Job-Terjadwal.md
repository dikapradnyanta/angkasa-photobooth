# AB-26 — Job Terjadwal (Laravel Scheduler)

## Deskripsi

Implementasi dua Artisan command yang dijalankan otomatis via Laravel Scheduler:

1. **`sessions:expire-stale`** — Menandai sesi PENDING/ACTIVE yang melampaui batas waktu sebagai EXPIRED.
2. **`stats:reconcile-daily`** — Rekomputasi rollup `daily_stats` agar data dashboard tetap konsisten.

---

## Jadwal Scheduler

| Command | Jadwal | Waktu (WIB) | Keterangan |
|---|---|---|---|
| `sessions:expire-stale` | `->hourly()` | Setiap jam | Bersihkan sesi yang terlupakan |
| `stats:reconcile-daily` | `->dailyAt('17:15')` UTC | 00:15 WIB | Rekonsiliasi rollup kemarin |
| `purge:expired-photos` | `->dailyAt('19:00')` UTC | 02:00 WIB | Hapus foto expired di Cloudinary |

File konfigurasi: [`routes/console.php`](../routes/console.php)

---

## Command 1: `sessions:expire-stale`

### Deskripsi

Menandai sesi PENDING atau ACTIVE yang sudah melampaui batas waktu menjadi EXPIRED.

**Kriteria timeout default:**
- `PENDING` : lebih dari **30 menit** sejak `created_at`
- `ACTIVE`  : lebih dari **60 menit** sejak `started_at` (fallback ke `created_at` jika null)

**Safety:**
- Hanya memproses status PENDING dan ACTIVE (sesi terminal tidak tersentuh)
- Dispatch `SessionStatusChanged` event agar `daily_stats` ter-update
- Idempoten: sesi yang sudah EXPIRED tidak akan diproses ulang
- Kegagalan per-sesi dicatat di log, job tetap lanjut ke sesi berikutnya

### Opsi

| Option | Default | Keterangan |
|---|---|---|
| `--pending-ttl=N` | `30` | Batas waktu (menit) sesi PENDING |
| `--active-ttl=N`  | `60` | Batas waktu (menit) sesi ACTIVE |
| `--dry-run`       | —    | Preview saja, tidak mengubah data |

### Contoh Penggunaan

```bash
# Jalankan dengan nilai default
php artisan sessions:expire-stale

# TTL custom: PENDING 15 menit, ACTIVE 45 menit
php artisan sessions:expire-stale --pending-ttl=15 --active-ttl=45

# Preview tanpa mengubah data
php artisan sessions:expire-stale --dry-run
```

### File

- **Command:** [`app/Console/Commands/ExpireStaleSessions.php`](../app/Console/Commands/ExpireStaleSessions.php)

---

## Command 2: `stats:reconcile-daily`

### Deskripsi

Rekomputasi seluruh dokumen `daily_stats` untuk tanggal tertentu (default: kemarin WIB).

**Fungsi utama:**
- Memastikan `daily_stats` konsisten meski ada event yang terlewat (restart server, deploy, race condition)
- Strategi: **full recompute** per `(date, kiosk_id)` — idempoten, dapat dijalankan ulang
- Menyalin logika dari listener AB-16 (`UpdateDailyStatOnStatusChange`)

**Proses:**
1. Tentukan rentang tanggal dalam UTC
2. Temukan semua `kiosk_id` unik yang punya sesi pada tanggal tersebut
3. Untuk setiap kiosk: hitung ulang `hourly`, `by_preset`, `totals`
4. Upsert dokumen `daily_stats` (create atau update)

### Opsi

| Option | Default | Keterangan |
|---|---|---|
| `--date=YYYY-MM-DD` | Kemarin WIB | Tanggal yang direkonsiliasi |
| `--dry-run`         | —           | Preview kiosk yang akan diproses, tanpa mengubah data |

### Contoh Penggunaan

```bash
# Rekonsiliasi kemarin (default)
php artisan stats:reconcile-daily

# Rekonsiliasi tanggal spesifik
php artisan stats:reconcile-daily --date=2026-11-15

# Preview tanpa mengubah data
php artisan stats:reconcile-daily --dry-run

# Preview tanggal spesifik
php artisan stats:reconcile-daily --date=2026-11-15 --dry-run
```

### File

- **Command:** [`app/Console/Commands/ReconcileDailyStats.php`](../app/Console/Commands/ReconcileDailyStats.php)

---

## Konfigurasi Schedule (routes/console.php)

```php
use App\Console\Commands\ExpireStaleSessions;
use App\Console\Commands\ReconcileDailyStats;
use App\Console\Commands\PurgeExpiredPhotos;

Schedule::command(ExpireStaleSessions::class)
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command(ReconcileDailyStats::class)
    ->dailyAt('17:15')   // 00:15 WIB (UTC+7)
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command(PurgeExpiredPhotos::class)
    ->dailyAt('19:00')   // 02:00 WIB (UTC+7)
    ->withoutOverlapping()
    ->runInBackground();
```

---

## Setup Hosting (Cron)

Tambahkan satu baris cron di server hosting untuk menjalankan Laravel Scheduler setiap menit:

```cron
* * * * * cd /path/to/angkasa-photobooth/backend && php artisan schedule:run >> /dev/null 2>&1
```

> **Catatan:** Laravel Scheduler hanya memerlukan satu cron entry ini. Scheduler yang akan
> memutuskan command mana yang perlu dijalankan pada setiap menit berdasarkan jadwal yang dikonfigurasi.

### Verifikasi Jadwal

```bash
# Lihat semua jadwal yang terdaftar
php artisan schedule:list

# Jalankan scheduler secara manual (untuk testing)
php artisan schedule:run

# Jalankan command secara manual
php artisan sessions:expire-stale --dry-run
php artisan stats:reconcile-daily --dry-run
```

---

## Tests

File test: [`tests/Feature/Console/ScheduledJobsTest.php`](../tests/Feature/Console/ScheduledJobsTest.php)

| Grup | Test | Keterangan |
|---|---|---|
| Expire PENDING | `expire_pending_session_yang_sudah_timeout` | Expire sesi PENDING > 30 menit |
| Expire PENDING | `tidak_expire_pending_yang_belum_timeout` | Jangan expire sesi < 30 menit |
| Expire ACTIVE  | `expire_active_session_yang_sudah_timeout` | Expire sesi ACTIVE > 60 menit |
| Expire ACTIVE  | `tidak_expire_active_yang_belum_timeout` | Jangan expire sesi < 60 menit |
| Safety | `tidak_memproses_sesi_terminal_done_cancelled` | DONE/CANCELLED/EXPIRED tidak tersentuh |
| Bulk | `expire_multiple_pending_sekaligus` | Proses banyak sesi sekaligus |
| Options | `custom_pending_ttl_via_option` | TTL custom via `--pending-ttl` |
| Dry-run | `dry_run_tidak_mengubah_status_sesi` | Mode preview tidak mengubah data |
| Log | `expire_job_mencatat_ringkasan_di_log` | Log summary ditulis |
| Reconcile | `reconcile_membuat_daily_stat_untuk_kiosk_yang_ada_sesi` | Create daily_stat baru |
| Reconcile | `reconcile_dengan_tanggal_custom_via_option` | Rekonsiliasi tanggal custom |
| Reconcile | `reconcile_idempoten_bisa_dijalankan_ulang` | Tidak duplikat jika dijalankan ulang |
| Reconcile | `reconcile_tanpa_sesi_tidak_error` | Graceful jika tidak ada sesi |
| Reconcile | `reconcile_dry_run_tidak_mengubah_data` | Dry-run tidak create daily_stat |
| Reconcile | `reconcile_menghitung_revenue_dari_payment_paid` | Revenue dihitung dari payment PAID |
| Reconcile | `reconcile_mencatat_log_ringkasan` | Log summary ditulis |
| Registration | `command_expire_stale_terdaftar_di_artisan` | Command terdaftar |
| Registration | `command_reconcile_daily_terdaftar_di_artisan` | Command terdaftar |

**Total: 18 tests, semua PASS ✅**

---

## Catatan Teknis

### Timezone

Semua waktu yang tampil di dashboard menggunakan **WIB (Asia/Jakarta, UTC+7)**. Namun MongoDB menyimpan timestamp dalam **UTC**. Command `stats:reconcile-daily` mengonversi rentang tanggal WIB ke UTC sebelum query.

### Idempoten

Kedua command dirancang idempoten:
- `sessions:expire-stale`: Hanya query sesi PENDING/ACTIVE, tidak menyentuh terminal state
- `stats:reconcile-daily`: Menggunakan `updateOrCreate` pada `(date, kiosk_id)` — tidak akan duplikat

### Error Handling

Kegagalan pada satu sesi/kiosk tidak menghentikan proses:
- Error dicatat di log Laravel (`Log::error`)
- Job tetap lanjut ke item berikutnya
