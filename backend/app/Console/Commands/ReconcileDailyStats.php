<?php

namespace App\Console\Commands;

use App\Models\DailyStat;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use MongoDB\BSON\UTCDateTime;

/**
 * Command: stats:reconcile-daily
 *
 * Rekonsiliasi rollup daily_stats untuk tanggal tertentu (default: kemarin WIB).
 *
 * Fungsi ini memastikan daily_stats konsisten meski ada event yang terlewat
 * (misalnya saat restart server, deploy, atau race condition).
 *
 * Strategi: full recompute per (date, kiosk_id) — idempoten.
 * Semua kiosk yang memiliki sesi pada tanggal tersebut akan dihitung ulang.
 *
 * Jadwal: harian 00:15 WIB (via console.php schedule)
 * Dapat dijalankan manual: php artisan stats:reconcile-daily [--date=2026-11-16]
 */
class ReconcileDailyStats extends Command
{
    protected $signature = 'stats:reconcile-daily
        {--date=        : Tanggal yang direkonsiliasi (YYYY-MM-DD WIB, default: kemarin)}
        {--dry-run      : Preview berapa kiosk yang akan diproses tanpa mengubah data}';

    protected $description = 'Recompute daily_stats untuk tanggal tertentu (default: kemarin WIB).';

    private const TIMEZONE = 'Asia/Jakarta';

    public function handle(): int
    {
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $dryRun = (bool) $this->option('dry-run');
        $dateOpt = $this->option('date');

        // Default: kemarin WIB
        $date = $dateOpt
            ? Carbon::createFromFormat('Y-m-d', $dateOpt, $tz)->toDateString()
            : Carbon::now($tz)->subDay()->toDateString();

        $this->info("[stats:reconcile-daily] Rekonsiliasi untuk tanggal: {$date}");

        if ($dryRun) {
            $this->warn('Mode DRY-RUN: tidak ada data yang akan diubah.');
        }

        // Rentang hari itu dalam UTC (untuk query MongoDB)
        $dayStart = Carbon::createFromFormat('Y-m-d', $date, $tz)->startOfDay()->utc();
        $dayEnd = Carbon::createFromFormat('Y-m-d', $date, $tz)->endOfDay()->utc();

        $fromMs = new UTCDateTime($dayStart->getTimestampMs());
        $toMs = new UTCDateTime($dayEnd->getTimestampMs());

        // Temukan semua kiosk_id unik yang punya sesi pada tanggal ini
        // Catatan: ->distinct() pada MongoDB ODM tidak andal untuk field tertentu,
        // gunakan ->get()->pluck()->unique() agar kompatibel.
        $kioskIds = Session::where('created_at', '>=', $fromMs)
            ->where('created_at', '<=', $toMs)
            ->get(['kiosk_id'])
            ->pluck('kiosk_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->info('[stats:reconcile-daily] Ditemukan '.count($kioskIds)." kiosk dengan sesi pada {$date}");

        $processed = 0;

        foreach ($kioskIds as $kioskId) {
            if ($dryRun) {
                $this->line("  [DRY-RUN] Akan recompute: kiosk={$kioskId}, date={$date}");
                $processed++;

                continue;
            }

            try {
                $this->recomputeForKiosk($date, $kioskId, $fromMs, $toMs, $tz);
                $processed++;
                $this->line("  ✓ kiosk={$kioskId}");
            } catch (\Throwable $e) {
                Log::error('[stats:reconcile-daily] Gagal recompute kiosk', [
                    'kiosk_id' => $kioskId,
                    'date' => $date,
                    'error' => $e->getMessage(),
                ]);
                $this->warn("  ✗ kiosk={$kioskId}: ".$e->getMessage());
            }
        }

        $this->info("[stats:reconcile-daily] Selesai. Kiosk diproses: {$processed}");

        Log::info('[stats:reconcile-daily] Selesai', [
            'date' => $date,
            'processed' => $processed,
            'dry_run' => $dryRun,
        ]);

        return self::SUCCESS;
    }

    /**
     * Recompute daily_stats untuk satu kiosk pada satu hari — salin logika dari AB-16 listener.
     * Idempoten: panggilan berulang menghasilkan data yang sama.
     */
    private function recomputeForKiosk(
        string $date,
        string $kioskId,
        UTCDateTime $fromMs,
        UTCDateTime $toMs,
        CarbonTimeZone $tz
    ): void {
        // 1. Ambil semua sesi hari itu untuk kiosk ini
        $sessions = Session::where('kiosk_id', $kioskId)
            ->where('created_at', '>=', $fromMs)
            ->where('created_at', '<=', $toMs)
            ->get();

        // 2. Ambil semua payment PAID hari itu untuk kiosk ini
        $payments = Payment::where('kiosk_id', $kioskId)
            ->where('status', 'PAID')
            ->where('paid_at', '>=', $fromMs)
            ->where('paid_at', '<=', $toMs)
            ->get()
            ->keyBy('session_id');

        // 3. Hitung hourly (24 slot WIB)
        $hourly = DailyStat::emptyHourly();

        foreach ($sessions as $sess) {
            $hour = Carbon::instance($sess->created_at)
                ->setTimezone($tz)
                ->format('H');

            $hourly[$hour]['sessions']++;

            if ($sess->status === 'DONE') {
                $hourly[$hour]['completed']++;
            }
        }

        foreach ($payments as $payment) {
            if (! $payment->paid_at) {
                continue;
            }

            $hour = Carbon::instance($payment->paid_at)
                ->setTimezone($tz)
                ->format('H');

            $hourly[$hour]['revenue_idr'] += (int) $payment->amount_idr;
        }

        // 4. Hitung by_preset
        $byPreset = [];

        foreach ($sessions as $sess) {
            $presetId = (string) $sess->preset_id;

            if (! isset($byPreset[$presetId])) {
                $byPreset[$presetId] = [
                    'sessions' => 0,
                    'completed' => 0,
                    'revenue_idr' => 0,
                ];
            }

            $byPreset[$presetId]['sessions']++;

            if ($sess->status === 'DONE') {
                $byPreset[$presetId]['completed']++;
            }

            $sessId = (string) $sess->_id;
            $payment = $payments->get($sessId);
            if ($payment) {
                $byPreset[$presetId]['revenue_idr'] += (int) $payment->amount_idr;
            }
        }

        // 5. Hitung totals
        $totals = [
            'sessions' => $sessions->count(),
            'completed' => (int) $sessions->where('status', 'DONE')->count(),
            'revenue_idr' => (int) $payments->sum('amount_idr'),
        ];

        // 6. Upsert (idempoten)
        DailyStat::updateOrCreate(
            ['date' => $date, 'kiosk_id' => $kioskId],
            [
                'hourly' => $hourly,
                'by_preset' => $byPreset,
                'totals' => $totals,
            ]
        );
    }
}
