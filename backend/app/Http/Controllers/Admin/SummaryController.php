<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SummaryRequest;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Http\JsonResponse;
use MongoDB\BSON\UTCDateTime;

/**
 * Controller untuk endpoint dashboard summary — AB-17.
 *
 * GET /api/admin/dashboard/summary
 *
 * Menyediakan 3 kartu statistik untuk dashboard admin:
 *   1. sesi      : total sesi hari ini + delta vs kemarin (jam yang sama)
 *   2. pendapatan: total revenue hari ini + delta + avg per sesi + proporsi QRIS
 *   3. selesai   : jumlah sesi DONE + sesi batal/gagal bayar + completion rate + delta
 *
 * "Delta" dihitung vs periode yang sama kemarin (window 0:00–saat ini WIB).
 * Jika parameter `date` diisi, periode referensi = hari itu full (00:00–23:59).
 */
class SummaryController extends Controller
{
    /** Zona waktu operasional AngkasaBooth */
    private const TIMEZONE = 'Asia/Jakarta';

    // =========================================================================
    // ENTRY POINT
    // =========================================================================

    /**
     * GET /api/admin/dashboard/summary
     *
     * Query params:
     *   date     : YYYY-MM-DD  (opsional, default: hari ini)
     *   kiosk_id : string      (opsional, filter per kiosk)
     */
    public function index(SummaryRequest $request): JsonResponse
    {
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $kioskId = $request->input('kiosk_id');

        // Tentukan rentang waktu "hari ini" (UTC)
        if ($request->filled('date')) {
            // date diisi → gunakan hari itu full (00:00–23:59 WIB)
            $refDay = Carbon::createFromFormat('Y-m-d', $request->input('date'), $tz);
            $todayFrom = $refDay->copy()->startOfDay();
            $todayTo = $refDay->copy()->endOfDay();

            // Periode pembanding = hari sebelumnya full
            $yestFrom = $refDay->copy()->subDay()->startOfDay();
            $yestTo = $refDay->copy()->subDay()->endOfDay();

            $isToday = false; // mode historis → delta full hari
        } else {
            // Default: hari ini sampai detik ini (live)
            $now = Carbon::now($tz);
            $todayFrom = $now->copy()->startOfDay();
            $todayTo = $now->copy(); // sampai sekarang

            // Kemarin window sama: 00:00 s.d. jam yang sama
            $yestFrom = $now->copy()->subDay()->startOfDay();
            $yestTo = $now->copy()->subDay();

            $isToday = true;
        }

        // Konversi ke UTC untuk MongoDB
        $todayFromUtc = $todayFrom->copy()->utc();
        $todayToUtc = $todayTo->copy()->utc();
        $yestFromUtc = $yestFrom->copy()->utc();
        $yestToUtc = $yestTo->copy()->utc();

        // ── Ambil data ──────────────────────────────────────────────────────
        $todayStats = $this->fetchDayStats($todayFromUtc, $todayToUtc, $kioskId);
        $yestStats = $this->fetchDayStats($yestFromUtc, $yestToUtc, $kioskId);

        // ── Kartu 1: Sesi ───────────────────────────────────────────────────
        $sessionCard = $this->buildSessionCard($todayStats, $yestStats);

        // ── Kartu 2: Pendapatan ─────────────────────────────────────────────
        $revenueCard = $this->buildRevenueCard($todayStats, $yestStats);

        // ── Kartu 3: Sesi Selesai ───────────────────────────────────────────
        $completedCard = $this->buildCompletedCard($todayStats, $yestStats);

        return response()->json([
            'data' => [
                'date' => $todayFrom->toDateString(),
                'kiosk_id' => $kioskId,
                'is_live' => $isToday,
                'as_of' => $todayTo->toIso8601String(),
                'sesi' => $sessionCard,
                'pendapatan' => $revenueCard,
                'selesai' => $completedCard,
            ],
        ]);
    }

    // =========================================================================
    // DATA FETCHING — satu agregasi untuk semua kartu
    // =========================================================================

    /**
     * Ambil semua statistik yang dibutuhkan untuk satu rentang hari.
     *
     * Mengembalikan:
     *   total_sessions  : jumlah sesi dibuat
     *   done_sessions   : sesi DONE
     *   cancelled       : sesi CANCELLED
     *   expired         : sesi EXPIRED
     *   total_revenue   : total payment PAID (amount_idr)
     *   qris_revenue    : revenue dari metode QRIS saja
     *   paid_count      : jumlah transaksi PAID
     */
    private function fetchDayStats(Carbon $fromUtc, Carbon $toUtc, ?string $kioskId): array
    {
        $fromMs = new UTCDateTime($fromUtc->getTimestampMs());
        $toMs = new UTCDateTime($toUtc->getTimestampMs());

        // ── Statistik sesi ──────────────────────────────────────────────────
        $sessionMatch = [
            'created_at' => ['$gte' => $fromMs, '$lte' => $toMs],
        ];
        if ($kioskId) {
            $sessionMatch['kiosk_id'] = $kioskId;
        }

        $sessionPipeline = [
            ['$match' => $sessionMatch],
            [
                '$group' => [
                    '_id' => null,
                    'total' => ['$sum' => 1],
                    'done' => ['$sum' => ['$cond' => [['$eq' => ['$status', 'DONE']], 1, 0]]],
                    'cancelled' => ['$sum' => ['$cond' => [['$eq' => ['$status', 'CANCELLED']], 1, 0]]],
                    'expired' => ['$sum' => ['$cond' => [['$eq' => ['$status', 'EXPIRED']], 1, 0]]],
                ],
            ],
        ];

        $sessionResult = collect(
            Session::raw(fn ($col) => $col->aggregate($sessionPipeline))
        )->first();

        // ── Statistik pembayaran PAID ────────────────────────────────────────
        $paymentMatch = [
            'paid_at' => ['$gte' => $fromMs, '$lte' => $toMs],
            'status' => 'PAID',
        ];
        if ($kioskId) {
            $paymentMatch['kiosk_id'] = $kioskId;
        }

        $paymentPipeline = [
            ['$match' => $paymentMatch],
            [
                '$group' => [
                    '_id' => null,
                    'total_revenue' => ['$sum' => '$amount_idr'],
                    'paid_count' => ['$sum' => 1],
                    'qris_revenue' => [
                        '$sum' => [
                            '$cond' => [['$eq' => ['$method', 'QRIS']], '$amount_idr', 0],
                        ],
                    ],
                ],
            ],
        ];

        $paymentResult = collect(
            Payment::raw(fn ($col) => $col->aggregate($paymentPipeline))
        )->first();

        return [
            'total_sessions' => $sessionResult ? (int) $sessionResult['total'] : 0,
            'done_sessions' => $sessionResult ? (int) $sessionResult['done'] : 0,
            'cancelled' => $sessionResult ? (int) $sessionResult['cancelled'] : 0,
            'expired' => $sessionResult ? (int) $sessionResult['expired'] : 0,
            'total_revenue' => $paymentResult ? (int) $paymentResult['total_revenue'] : 0,
            'qris_revenue' => $paymentResult ? (int) $paymentResult['qris_revenue'] : 0,
            'paid_count' => $paymentResult ? (int) $paymentResult['paid_count'] : 0,
        ];
    }

    // =========================================================================
    // KARTU BUILDERS
    // =========================================================================

    /**
     * Kartu 1 — Sesi: total sesi, delta pct vs kemarin, target harian, pct pencapaian target.
     *
     * Target harian diambil dari config atau default 50 sesi/hari.
     */
    private function buildSessionCard(array $today, array $yest): array
    {
        $total = $today['total_sessions'];
        $target = (int) config('angkasa.daily_session_target', 50);

        return [
            'total' => $total,
            'delta_pct' => $this->deltaPct($today['total_sessions'], $yest['total_sessions']),
            'target' => $target,
            'target_achieved_pct' => $target > 0 ? (float) round($total / $target * 100, 1) : null,
        ];
    }

    /**
     * Kartu 2 — Pendapatan: total revenue, delta pct, avg per sesi, proporsi QRIS.
     */
    private function buildRevenueCard(array $today, array $yest): array
    {
        $total = $today['total_revenue'];
        $paidCount = $today['paid_count'];
        $avgPerSession = $paidCount > 0 ? (int) round($total / $paidCount) : 0;

        return [
            'total_idr' => $total,
            'delta_pct' => $this->deltaPct($today['total_revenue'], $yest['total_revenue']),
            'avg_per_session' => $avgPerSession,
            'qris_share_pct' => $total > 0
                ? (float) round($today['qris_revenue'] / $total * 100, 1)
                : 0.0,
        ];
    }

    /**
     * Kartu 3 — Sesi Selesai: jumlah selesai, batal+gagal bayar, completion rate, delta rate.
     *
     * "batal_bayar" = CANCELLED + EXPIRED (sesi yang tidak diselesaikan).
     * completion_rate_pct = done / total_sessions * 100
     */
    private function buildCompletedCard(array $today, array $yest): array
    {
        $done = $today['done_sessions'];
        $batalBayar = $today['cancelled'] + $today['expired'];
        $total = $today['total_sessions'];

        $ratePct = $total > 0 ? (float) round($done / $total * 100, 1) : 0.0;

        // Delta rate = selisih completion rate vs kemarin (dalam poin persentase)
        $yestTotal = $yest['total_sessions'];
        $yestDone = $yest['done_sessions'];
        $yestRate = $yestTotal > 0 ? (float) round($yestDone / $yestTotal * 100, 1) : 0.0;
        $deltaRate = (float) round($ratePct - $yestRate, 1);

        return [
            'selesai' => $done,
            'batal_bayar' => $batalBayar,
            'rate_pct' => $ratePct,
            'delta_pct' => $deltaRate, // selisih poin persentase vs kemarin
        ];
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Hitung perubahan persentase dari nilai lama ke nilai baru.
     * Kembalikan null jika nilai lama = 0 (tidak bisa dihitung).
     *
     * @return float|null persentase perubahan, dibulatkan 1 desimal
     */
    private function deltaPct(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : null;
        }

        return (float) round(($current - $previous) / $previous * 100, 1);
    }
}
