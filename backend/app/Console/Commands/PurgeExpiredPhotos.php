<?php

namespace App\Console\Commands;

use App\Contracts\StorageInterface;
use App\Models\Session;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Command: photos:purge-expired
 *
 * Job retensi harian — menghapus foto dari Cloudinary untuk sesi yang
 * share_link_expires_at sudah kedaluwarsa.
 *
 * Kriteria sesi yang diproses:
 *   - status = DONE
 *   - share_link_expires_at <= now()
 *   - photos tidak kosong (ada yang perlu dihapus)
 *
 * Yang TIDAK diubah:
 *   - metadata sesi (session tetap ada di DB)
 *   - data pembayaran
 *   - data statistik (daily_stats)
 *
 * Safety:
 *   - Idempoten: sesi yang sudah dibersihkan (photos=[]) akan dilewati
 *   - Kegagalan Cloudinary per-foto dicatat di log tapi tidak menghentikan job
 *   - final_image_url juga dibersihkan (nulled) setelah foto dihapus
 *
 * Schedule: harian, biasanya jam 02:00 pagi (di AppServiceProvider atau Kernel)
 */
class PurgeExpiredPhotos extends Command
{
    protected $signature = 'photos:purge-expired
        {--dry-run : Jalankan tanpa benar-benar menghapus (preview saja)}
        {--batch=100 : Jumlah sesi diproses per iterasi (default: 100)}';

    protected $description = 'Hapus foto kedaluwarsa dari Cloudinary untuk sesi yang share_link-nya sudah expired.';

    public function __construct(private readonly StorageInterface $storage)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $batchSize = (int) ($this->option('batch') ?: 100);

        $this->info('[photos:purge-expired] Mulai job retensi foto...');

        if ($dryRun) {
            $this->warn('Mode DRY-RUN: tidak ada yang akan dihapus.');
        }

        $totalSessions = 0;
        $totalPhotos = 0;
        $totalErrors = 0;

        // Query: sesi DONE, share_link_expires_at sudah lewat, masih punya foto
        Session::where('status', 'DONE')
            ->where('share_link_expires_at', '<=', now())
            ->where('photos', '!=', [])
            ->chunkById($batchSize, function ($sessions) use ($dryRun, &$totalSessions, &$totalPhotos, &$totalErrors) {
                foreach ($sessions as $session) {
                    [$deleted, $errors] = $this->processSession($session, $dryRun);
                    $totalSessions++;
                    $totalPhotos += $deleted;
                    $totalErrors += $errors;
                }
            });

        $this->info(sprintf(
            '[photos:purge-expired] Selesai. Sesi: %d | Foto dihapus: %d | Error: %d',
            $totalSessions,
            $totalPhotos,
            $totalErrors,
        ));

        Log::info('[photos:purge-expired] Selesai', [
            'total_sessions' => $totalSessions,
            'total_photos' => $totalPhotos,
            'total_errors' => $totalErrors,
            'dry_run' => $dryRun,
        ]);

        return self::SUCCESS;
    }

    /**
     * Proses satu sesi: hapus semua foto dari Cloudinary, lalu bersihkan array photos.
     *
     * @return array{int, int} [jumlah_foto_dihapus, jumlah_error]
     */
    private function processSession(Session $session, bool $dryRun): array
    {
        $photos = $session->photos ?? [];
        $deleted = 0;
        $errors = 0;
        $deletedIds = [];
        $sessionId = (string) $session->_id;

        foreach ($photos as $photo) {
            $cloudinaryId = $photo['cloudinary_id'] ?? null;

            if (! $cloudinaryId) {
                // Foto tanpa cloudinary_id — lewati, tidak dihitung error
                continue;
            }

            if ($dryRun) {
                $this->line("  [DRY-RUN] Akan hapus: {$cloudinaryId} (sesi {$sessionId})");
                $deleted++;

                continue;
            }

            try {
                $ok = $this->storage->delete($cloudinaryId, ['invalidate' => true]);

                if ($ok) {
                    $deleted++;
                    $deletedIds[] = $cloudinaryId;
                } else {
                    $errors++;
                    Log::warning('[photos:purge-expired] Cloudinary delete gagal (result != ok)', [
                        'session_id' => $sessionId,
                        'cloudinary_id' => $cloudinaryId,
                    ]);
                }
            } catch (Throwable $e) {
                $errors++;
                Log::error('[photos:purge-expired] Exception saat hapus foto', [
                    'session_id' => $sessionId,
                    'cloudinary_id' => $cloudinaryId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Hapus dari photos hanya yang berhasil dihapus; sisanya dipertahankan untuk retry.
        // final_image_url dinolkan hanya jika tidak ada kegagalan.
        if (! $dryRun && $deleted > 0) {
            $session->update([
                'photos' => array_values(array_filter(
                    $photos,
                    fn (array $photo): bool => ! in_array($photo['cloudinary_id'] ?? null, $deletedIds, true),
                )),
                ...($errors === 0 ? ['final_image_url' => null] : []),
            ]);
        }

        return [$deleted, $errors];
    }
}
