# AB-87 — [TEST] Job Retensi: Hapus Foto Kedaluwarsa dari Cloudinary

**Tanggal implementasi:** 17 November 2026  
**Author:** Backend AngkasaBooth  
**Branch:** `feature/ab-87-purge-expired-photos`

---

## Ringkasan

Job retensi harian (`photos:purge-expired`) yang menghapus foto dari Cloudinary untuk sesi-sesi yang tautan unduhnya sudah kedaluwarsa. Metadata sesi, pembayaran, dan statistik tetap utuh — hanya array `photos` dan `final_image_url` yang dikosongkan.

---

## Artisan Command

```bash
php artisan photos:purge-expired [--dry-run] [--batch=100]
```

| Option | Default | Keterangan |
|--------|---------|-----------|
| `--dry-run` | false | Preview saja, tidak benar-benar menghapus |
| `--batch` | 100 | Jumlah sesi per iterasi (`chunkById`) |

---

## Kriteria Sesi yang Diproses

```
status = 'DONE'
AND share_link_expires_at <= NOW()
AND photos != []
```

Sesi yang **tidak** diproses:
- Status bukan `DONE` (CANCELLED, EXPIRED, PENDING, dll.)
- `share_link_expires_at` masih di masa depan
- `photos` sudah kosong (idempoten — aman dijalankan ulang)

---

## Yang Dihapus vs Tetap Ada

| Field | Setelah Job |
|-------|------------|
| `photos[]` | ✅ Dikosongkan `[]` |
| `final_image_url` | ✅ Dinullkan |
| Dokumen sesi | ⛔ Tetap ada (tidak dihapus) |
| Data pembayaran | ⛔ Tetap ada |
| Data statistik (`daily_stats`) | ⛔ Tetap ada |
| `status`, `amount_idr`, `completed_at` | ⛔ Tidak berubah |

---

## Jadwal (Schedule)

Terdaftar di `routes/console.php`:

```php
Schedule::command(PurgeExpiredPhotos::class)
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/purge-expired-photos.log'));
```

---

## Error Handling

- **Cloudinary return false** → Log warning, lanjut ke foto berikutnya
- **Exception** (timeout, network error) → Log error, lanjut ke foto berikutnya
- **Foto tanpa `cloudinary_id`** → Dilewati tanpa error
- **Job exit code** → Selalu `SUCCESS` (0), tidak pernah crash akibat error per-foto

---

## File yang Dibuat / Dimodifikasi

| File | Keterangan |
|------|-----------|
| `app/Console/Commands/PurgeExpiredPhotos.php` | Command baru |
| `routes/console.php` | Register schedule harian 02:00 |
| `tests/Feature/Console/PurgeExpiredPhotosTest.php` | 14 test cases |
| `docs/AB-87-Job-Retensi-Foto.md` | Dokumentasi ini |

---

## Test Coverage

14 tests, 47 assertions — semua PASS.

| Kategori | Test |
|----------|------|
| **Skenario utama** | Hapus foto expired, tidak hapus yang belum expired, tidak hapus non-DONE, metadata tetap ada, idempoten sesi bersih |
| **Error handling** | Cloudinary gagal (false) → warning log + job lanjut, exception → error log + foto berikutnya tetap diproses, foto tanpa cloudinary_id dilewati |
| **Multiple sessions** | Semua sesi expired diproses, banyak foto dalam 1 sesi semua dihapus |
| **Dry-run** | Tidak menghapus apapun, photos tetap ada |
| **Log** | Ringkasan `total_sessions/photos/errors/dry_run` dicatat |
| **Exit code** | SUCCESS saat tidak ada sesi, idempoten run ke-2 |
