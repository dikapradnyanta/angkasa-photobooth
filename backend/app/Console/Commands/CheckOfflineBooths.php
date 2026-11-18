<?php

namespace App\Console\Commands;

use App\Models\Kiosk;
use App\Services\AlertService;
use Illuminate\Console\Command;

/**
 * Command: booths:check-offline — AB-31.
 *
 * Mendeteksi booth (kiosk) berstatus ONLINE yang tidak mengirim heartbeat
 * (`last_ping_at`) lebih dari N menit, lalu mengirim alert `booth.offline`
 * (dedupe per booth). Tidak mengubah data kiosk.
 */
class CheckOfflineBooths extends Command
{
    protected $signature = 'booths:check-offline
        {--minutes= : Batas tanpa heartbeat dalam menit (default: config alerts.booth_offline_after_minutes)}';

    protected $description = 'Kirim alert untuk booth ONLINE yang tidak mengirim heartbeat.';

    public function handle(): int
    {
        $minutes = (int) ($this->option('minutes') ?: config('alerts.booth_offline_after_minutes', 5));
        $threshold = now()->subMinutes($minutes);

        $stale = Kiosk::where('status', 'ONLINE')
            ->where(function ($q) use ($threshold) {
                $q->whereNull('last_ping_at')->orWhere('last_ping_at', '<', $threshold);
            })
            ->get();

        $alerted = 0;

        foreach ($stale as $kiosk) {
            $sent = AlertService::notify(
                'error',
                'booth.offline',
                "Booth '{$kiosk->name}' tidak mengirim heartbeat > {$minutes} menit.",
                [
                    'booth_id' => (string) $kiosk->_id,
                    'booth_name' => $kiosk->name,
                    'last_ping_at' => $kiosk->last_ping_at?->toIso8601String(),
                    'offline_after_minutes' => $minutes,
                ],
                dedupeKey: (string) $kiosk->_id,
            );

            $alerted += $sent ? 1 : 0;
        }

        $this->info("[booths:check-offline] Booth stale: {$stale->count()} | Alert terkirim: {$alerted}");

        return self::SUCCESS;
    }
}
