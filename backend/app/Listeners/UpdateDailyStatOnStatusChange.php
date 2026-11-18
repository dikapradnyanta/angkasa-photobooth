<?php

namespace App\Listeners;

use App\Events\SessionStatusChanged;
use App\Models\DailyStat;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use MongoDB\BSON\UTCDateTime;

/**
 * Listener: Rekonstruksi rollup daily_stats saat status sesi berubah — AB-16.
 *
 * Strategi: **full recompute** (bukan incremental) untuk menjamin idempoten.
 * Setiap kali status berubah, seluruh statistik hari itu + kiosk dihitung
 * ulang dari data mentah (photo_sessions + payments). Ini aman selama
 * volume data per hari masih kecil (beta).
 *
 * Jika volume besar, ganti dengan incremental increment/decrement per field.
 *
 * Proses:
 * 1. Ambil semua sesi hari itu untuk kiosk yang bersangkutan
 * 2. Ambil semua payment PAID hari itu untuk kiosk tersebut
 * 3. Hitung hourly (24 slot WIB), by_preset, totals
 * 4. Upsert dokumen daily_stats
 */
class UpdateDailyStatOnStatusChange
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Handle the event.
     * Dipanggil secara synchronous (tidak di-queue) agar data konsisten saat
     * endpoint dashboard/summary dibaca.
     */
    public function handle(SessionStatusChanged $event): void
    {
        $session = $event->session;

        // Tentukan tanggal hari WIB dari created_at sesi
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $date = Carbon::instance($session->created_at)->setTimezone($tz)->toDateString();
        $kioskId = $session->kiosk_id;

        // Rentang hari itu dalam UTC (untuk query MongoDB)
        $dayStart = Carbon::createFromFormat('Y-m-d', $date, $tz)->startOfDay()->utc();
        $dayEnd = Carbon::createFromFormat('Y-m-d', $date, $tz)->endOfDay()->utc();

        $fromMs = new UTCDateTime($dayStart->getTimestampMs());
        $toMs = new UTCDateTime($dayEnd->getTimestampMs());

        // ── 1. Ambil semua sesi hari itu untuk kiosk ini ────────────────────
        $sessions = Session::where('kiosk_id', $kioskId)
            ->where('created_at', '>=', $fromMs)
            ->where('created_at', '<=', $toMs)
            ->get();

        // ── 2. Ambil semua payment PAID hari itu untuk kiosk ini ─────────────
        $payments = Payment::where('kiosk_id', $kioskId)
            ->where('status', 'PAID')
            ->where('paid_at', '>=', $fromMs)
            ->where('paid_at', '<=', $toMs)
            ->get()
            ->keyBy('session_id'); // map session_id → payment

        // ── 3. Hitung hourly (24 slot WIB) ───────────────────────────────────
        $hourly = DailyStat::emptyHourly();

        foreach ($sessions as $sess) {
            $hour = Carbon::instance($sess->created_at)
                ->setTimezone($tz)
                ->format('H'); // "00"–"23"

            $hourly[$hour]['sessions']++;

            if ($sess->status === 'DONE') {
                $hourly[$hour]['completed']++;
            }
        }

        // Revenue di slot jam paid_at (WIB)
        foreach ($payments as $payment) {
            if (! $payment->paid_at) {
                continue;
            }

            $hour = Carbon::instance($payment->paid_at)
                ->setTimezone($tz)
                ->format('H');

            $hourly[$hour]['revenue_idr'] += (int) $payment->amount_idr;
        }

        // ── 4. Hitung by_preset ───────────────────────────────────────────────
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

            // Revenue dari payment yang terkait sesi ini (jika ada dan PAID)
            $sessId = (string) $sess->_id;
            $payment = $payments->get($sessId);
            if ($payment) {
                $byPreset[$presetId]['revenue_idr'] += (int) $payment->amount_idr;
            }
        }

        // ── 5. Hitung totals ──────────────────────────────────────────────────
        $totalSessions = $sessions->count();
        $totalCompleted = $sessions->where('status', 'DONE')->count();
        $totalRevenue = $payments->sum('amount_idr');

        $totals = [
            'sessions' => $totalSessions,
            'completed' => (int) $totalCompleted,
            'revenue_idr' => (int) $totalRevenue,
        ];

        // ── 6. Upsert daily_stats (idempoten) ────────────────────────────────
        DailyStat::where('date', $date)
            ->where('kiosk_id', $kioskId)
            ->updateOrCreate(
                ['date' => $date, 'kiosk_id' => $kioskId],
                [
                    'hourly' => $hourly,
                    'by_preset' => $byPreset,
                    'totals' => $totals,
                ]
            );
    }
}
