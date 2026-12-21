<?php

namespace App\Console\Commands;

use App\Events\SessionStatusChanged;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Command: sessions:expire-stale
 *
 * Tandai sesi dan pembayaran yang sudah melampaui batas waktu sebagai EXPIRED.
 *
 * Kriteria timeout default (dapat di-override via options):
 *   - PENDING    : 15 menit sejak created_at
 *   - ACTIVE     : 15 menit sejak started_at (fallback created_at)
 *   - CAPTURING  : 10 menit sejak phase_started_at (fallback created_at)
 *   - DECORATING : 15 menit sejak phase_started_at (fallback created_at)
 *   - Payment    : expired_at atau 15 menit sejak created_at
 *
 * Schedule: setiap 5 menit.
 */
class ExpireStaleSessions extends Command
{
    protected $signature = 'sessions:expire-stale
        {--pending-ttl=15    : Menit batas waktu sesi PENDING (default: 15)}
        {--active-ttl=15     : Menit batas waktu sesi ACTIVE (default: 15)}
        {--capturing-ttl=10  : Menit batas waktu sesi CAPTURING (default: 10)}
        {--decorating-ttl=15 : Menit batas waktu sesi DECORATING (default: 15)}
        {--payment-ttl=15    : Menit batas waktu payment PENDING (default: 15)}
        {--dry-run           : Preview saja tanpa benar-benar mengubah status}';

    protected $description = 'Tandai sesi dan payment yang timeout menjadi EXPIRED.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $ttls = [
            'pending' => (int) ($this->option('pending-ttl') ?: 15),
            'active' => (int) ($this->option('active-ttl') ?: 15),
            'capturing' => (int) ($this->option('capturing-ttl') ?: 10),
            'decorating' => (int) ($this->option('decorating-ttl') ?: 15),
            'payment' => (int) ($this->option('payment-ttl') ?: 15),
        ];

        $counts = [
            'pending_expired' => $this->expireSessions('PENDING', $ttls['pending'], $dryRun, 'created_at'),
            'active_expired' => $this->expireSessions('ACTIVE', $ttls['active'], $dryRun, 'started_at', 'created_at'),
            'capturing_expired' => $this->expireSessions('CAPTURING', $ttls['capturing'], $dryRun, 'phase_started_at', 'created_at'),
            'decorating_expired' => $this->expireSessions('DECORATING', $ttls['decorating'], $dryRun, 'phase_started_at', 'created_at'),
            'payment_expired' => $this->expirePayments($ttls['payment'], $dryRun),
        ];

        $total = array_sum($counts);

        $this->info('[sessions:expire-stale] Selesai. '.collect($counts)->map(fn (int $count, string $key) => "{$key}: {$count}")->implode(' | ')." | Total: {$total}");
        Log::info('[sessions:expire-stale] Selesai', $counts + ['total' => $total, 'dry_run' => $dryRun]);

        return self::SUCCESS;
    }

    private function expireSessions(
        string $status,
        int $ttlMinutes,
        bool $dryRun,
        string $reference,
        ?string $fallback = null,
    ): int {
        $cutoff = Carbon::now()->subMinutes($ttlMinutes);
        $count = 0;

        Session::where('status', $status)
            ->where(function ($query) use ($cutoff, $reference, $fallback) {
                $query->where($reference, '<=', $cutoff);

                if ($fallback) {
                    $query->orWhere(function ($q) use ($cutoff, $reference, $fallback) {
                        $q->whereNull($reference)->where($fallback, '<=', $cutoff);
                    });
                }
            })
            ->chunkById(100, function ($sessions) use ($dryRun, &$count, $status) {
                foreach ($sessions as $session) {
                    if ($dryRun) {
                        $this->line("  [DRY-RUN] {$status} → EXPIRED: {$session->_id}");
                        $count++;

                        continue;
                    }

                    try {
                        $updated = Session::query()
                            ->where('_id', $session->getKey())
                            ->where('status', $status)
                            // booth_released_at ikut diisi agar bilik langsung bebas
                            // (bulk update melewati transitionTo yang biasanya mengisinya).
                            ->update(['status' => 'EXPIRED', 'booth_released_at' => now()]);

                        if ($updated === 1) {
                            SessionStatusChanged::dispatch($session, $status, 'EXPIRED');
                            $count++;
                        }
                    } catch (\Throwable $e) {
                        Log::error('[sessions:expire-stale] Gagal expire sesi', [
                            'session_id' => (string) $session->_id,
                            'status' => $status,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $count;
    }

    private function expirePayments(int $ttlMinutes, bool $dryRun): int
    {
        $cutoff = Carbon::now()->subMinutes($ttlMinutes);
        $count = 0;

        Payment::where('status', 'PENDING')
            ->where(function ($query) use ($cutoff) {
                $query->where('expired_at', '<=', now())
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNull('expired_at')->where('created_at', '<=', $cutoff);
                    });
            })
            ->chunkById(100, function ($payments) use ($dryRun, &$count) {
                foreach ($payments as $payment) {
                    if ($dryRun) {
                        $this->line("  [DRY-RUN] PAYMENT PENDING → EXPIRED: {$payment->_id}");
                        $count++;

                        continue;
                    }

                    $updated = Payment::query()
                        ->where('_id', $payment->getKey())
                        ->where('status', 'PENDING')
                        ->update(['status' => 'EXPIRED']);

                    $count += $updated;
                }
            });

        return $count;
    }
}
