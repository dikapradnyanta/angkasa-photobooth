<?php

namespace App\Console\Commands;

use App\Events\SessionStatusChanged;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Command: sessions:expire-stale
 *
 * Tandai sesi PENDING atau ACTIVE yang sudah melampaui batas waktu sebagai EXPIRED.
 *
 * Kriteria timeout default (dapat di-override via options):
 *   - PENDING  : lebih dari 30 menit sejak created_at
 *   - ACTIVE   : lebih dari 60 menit sejak started_at (atau created_at jika started_at null)
 *
 * Safety:
 *   - Hanya memproses status PENDING dan ACTIVE
 *   - Dispatch SessionStatusChanged event agar daily_stats ter-update
 *   - Idempoten: sesi yang sudah EXPIRED tidak akan diproses lagi
 *   - Kegagalan per-sesi dicatat di log, job tetap lanjut
 *
 * Schedule: setiap jam (atau lebih sering sesuai kebutuhan)
 */
class ExpireStaleSessions extends Command
{
    protected $signature = 'sessions:expire-stale
        {--pending-ttl=30  : Menit batas waktu sesi PENDING (default: 30)}
        {--active-ttl=60   : Menit batas waktu sesi ACTIVE (default: 60)}
        {--dry-run          : Preview saja tanpa benar-benar mengubah status}';

    protected $description = 'Tandai sesi PENDING/ACTIVE yang timeout menjadi EXPIRED.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $pendingTtl = (int) ($this->option('pending-ttl') ?: 30);
        $activeTtl = (int) ($this->option('active-ttl') ?: 60);

        $this->info("[sessions:expire-stale] Mulai. pending-ttl={$pendingTtl}m, active-ttl={$activeTtl}m");

        if ($dryRun) {
            $this->warn('Mode DRY-RUN: tidak ada status yang akan diubah.');
        }

        $pendingExpired = $this->expirePending($pendingTtl, $dryRun);
        $activeExpired = $this->expireActive($activeTtl, $dryRun);

        $total = $pendingExpired + $activeExpired;

        $this->info("[sessions:expire-stale] Selesai. PENDING expired: {$pendingExpired} | ACTIVE expired: {$activeExpired} | Total: {$total}");

        Log::info('[sessions:expire-stale] Selesai', [
            'pending_expired' => $pendingExpired,
            'active_expired' => $activeExpired,
            'total' => $total,
            'dry_run' => $dryRun,
        ]);

        return self::SUCCESS;
    }

    /**
     * Expire sesi PENDING yang sudah lebih dari $ttlMinutes menit.
     */
    private function expirePending(int $ttlMinutes, bool $dryRun): int
    {
        $cutoff = Carbon::now()->subMinutes($ttlMinutes);
        $count = 0;

        Session::where('status', 'PENDING')
            ->where('created_at', '<=', $cutoff)
            ->chunkById(100, function ($sessions) use ($dryRun, &$count) {
                foreach ($sessions as $session) {
                    if ($dryRun) {
                        $this->line("  [DRY-RUN] PENDING → EXPIRED: {$session->_id} (created_at: {$session->created_at})");
                        $count++;

                        continue;
                    }

                    try {
                        $oldStatus = $session->status;
                        $session->status = 'EXPIRED';
                        $session->save();

                        SessionStatusChanged::dispatch($session, $oldStatus, 'EXPIRED');
                        $count++;
                    } catch (\Throwable $e) {
                        Log::error('[sessions:expire-stale] Gagal expire PENDING', [
                            'session_id' => (string) $session->_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $count;
    }

    /**
     * Expire sesi ACTIVE yang sudah lebih dari $ttlMinutes menit.
     * Referensi waktu: started_at jika ada, fallback ke created_at.
     */
    private function expireActive(int $ttlMinutes, bool $dryRun): int
    {
        $cutoff = Carbon::now()->subMinutes($ttlMinutes);
        $count = 0;

        // Ambil ACTIVE yang started_at sudah lama (atau created_at jika started_at null)
        Session::where('status', 'ACTIVE')
            ->where(function ($query) use ($cutoff) {
                $query->where('started_at', '<=', $cutoff)
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNull('started_at')
                            ->where('created_at', '<=', $cutoff);
                    });
            })
            ->chunkById(100, function ($sessions) use ($dryRun, &$count) {
                foreach ($sessions as $session) {
                    if ($dryRun) {
                        $ref = $session->started_at ?? $session->created_at;
                        $this->line("  [DRY-RUN] ACTIVE → EXPIRED: {$session->_id} (ref: {$ref})");
                        $count++;

                        continue;
                    }

                    try {
                        $oldStatus = $session->status;
                        $session->status = 'EXPIRED';
                        $session->save();

                        SessionStatusChanged::dispatch($session, $oldStatus, 'EXPIRED');
                        $count++;
                    } catch (\Throwable $e) {
                        Log::error('[sessions:expire-stale] Gagal expire ACTIVE', [
                            'session_id' => (string) $session->_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $count;
    }
}
