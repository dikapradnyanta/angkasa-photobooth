<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrendRequest;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use MongoDB\BSON\UTCDateTime;

/**
 * Controller untuk endpoint tren sesi & pendapatan — AB-18.
 *
 * GET /api/admin/dashboard/trend
 *
 * Menyediakan dua jenis data:
 *   1. time_series  : grafik sesi & pendapatan per periode (harian/mingguan/bulanan)
 *   2. peak_hours   : heatmap jam puncak — jumlah sesi per jam dalam rentang tanggal
 *
 * Semua grouping dilakukan dalam zona waktu WIB (Asia/Jakarta, UTC+7).
 * Data disimpan di DB sebagai UTC, dikonversi saat agregasi via $dateToString + timezone.
 */
class TrendController extends Controller
{
    /** Zona waktu operasional AngkasaBooth */
    private const TIMEZONE = 'Asia/Jakarta';

    // =========================================================================
    // ENTRY POINT
    // =========================================================================

    /**
     * GET /api/admin/dashboard/trend
     *
     * Query params:
     *   granularity  : daily | weekly | monthly  (wajib)
     *   date_from    : YYYY-MM-DD  (default: 30 hari lalu untuk daily, 12 minggu lalu untuk weekly, 12 bulan lalu untuk monthly)
     *   date_to      : YYYY-MM-DD  (default: hari ini)
     *   kiosk_id     : string      (opsional, filter per kiosk)
     */
    public function index(TrendRequest $request): JsonResponse
    {
        $granularity = $request->input('granularity');
        $kioskId = $request->input('kiosk_id');

        // Hitung rentang tanggal default berdasarkan granularity
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $today = Carbon::now($tz)->startOfDay();

        $defaultFrom = match ($granularity) {
            'daily' => $today->copy()->subDays(29),    // 30 hari terakhir
            'weekly' => $today->copy()->subWeeks(11)->startOfWeek(), // 12 minggu terakhir
            'monthly' => $today->copy()->subMonths(11)->startOfMonth(), // 12 bulan terakhir
        };

        $dateFrom = $request->filled('date_from')
            ? Carbon::createFromFormat('Y-m-d', $request->input('date_from'), $tz)->startOfDay()
            : $defaultFrom;

        $dateTo = $request->filled('date_to')
            ? Carbon::createFromFormat('Y-m-d', $request->input('date_to'), $tz)->endOfDay()
            : $today->copy()->endOfDay();

        // Konversi ke UTC untuk query MongoDB
        $fromUtc = $dateFrom->copy()->utc();
        $toUtc = $dateTo->copy()->utc();

        // Jalankan agregasi
        $timeSeries = $this->buildTimeSeries($granularity, $fromUtc, $toUtc, $kioskId);
        $peakHours = $this->buildPeakHours($fromUtc, $toUtc, $kioskId);

        return response()->json([
            'data' => [
                'granularity' => $granularity,
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'kiosk_id' => $kioskId,
                'time_series' => $timeSeries,
                'peak_hours' => $peakHours,
            ],
        ]);
    }

    // =========================================================================
    // TIME SERIES — sesi & pendapatan per periode
    // =========================================================================

    /**
     * Bangun data time-series dari koleksi photo_sessions dan payments.
     *
     * Setiap titik data berisi:
     *   - period      : label periode (mis. "2026-11-17" / "2026-W46" / "2026-11")
     *   - sessions    : jumlah sesi dibuat dalam periode ini
     *   - completed   : jumlah sesi selesai (DONE)
     *   - revenue_idr : total pendapatan dari payment PAID dalam periode ini
     *
     * @return array<int, array{period: string, sessions: int, completed: int, revenue_idr: int}>
     */
    private function buildTimeSeries(
        string $granularity,
        Carbon $fromUtc,
        Carbon $toUtc,
        ?string $kioskId
    ): array {
        // Format tanggal di MongoDB $dateToString sesuai granularity
        $dateFormat = match ($granularity) {
            'daily' => '%Y-%m-%d',
            'weekly' => '%G-W%V',   // ISO week: "2026-W46"
            'monthly' => '%Y-%m',
        };

        // ── Agregasi sesi per periode ───────────────────────────────────────
        $sessionMatch = [
            'created_at' => [
                '$gte' => new UTCDateTime($fromUtc->getTimestampMs()),
                '$lte' => new UTCDateTime($toUtc->getTimestampMs()),
            ],
        ];
        if ($kioskId) {
            $sessionMatch['kiosk_id'] = $kioskId;
        }

        $sessionPipeline = [
            ['$match' => $sessionMatch],
            [
                '$group' => [
                    '_id' => [
                        '$dateToString' => [
                            'format' => $dateFormat,
                            'date' => '$created_at',
                            'timezone' => self::TIMEZONE,
                        ],
                    ],
                    'sessions' => ['$sum' => 1],
                    'completed' => [
                        '$sum' => [
                            '$cond' => [
                                ['$eq' => ['$status', 'DONE']],
                                1,
                                0,
                            ],
                        ],
                    ],
                ],
            ],
            ['$sort' => ['_id' => 1]],
        ];

        $sessionRows = collect(
            Session::raw(fn ($col) => $col->aggregate($sessionPipeline))
        )->keyBy('_id');

        // ── Agregasi pendapatan per periode (hanya payment PAID) ───────────
        $paymentMatch = [
            'paid_at' => [
                '$gte' => new UTCDateTime($fromUtc->getTimestampMs()),
                '$lte' => new UTCDateTime($toUtc->getTimestampMs()),
            ],
            'status' => 'PAID',
        ];
        if ($kioskId) {
            $paymentMatch['kiosk_id'] = $kioskId;
        }

        $revenuePipeline = [
            ['$match' => $paymentMatch],
            [
                '$group' => [
                    '_id' => [
                        '$dateToString' => [
                            'format' => $dateFormat,
                            'date' => '$paid_at',
                            'timezone' => self::TIMEZONE,
                        ],
                    ],
                    'revenue_idr' => ['$sum' => '$amount_idr'],
                ],
            ],
            ['$sort' => ['_id' => 1]],
        ];

        $revenueRows = collect(
            Payment::raw(fn ($col) => $col->aggregate($revenuePipeline))
        )->keyBy('_id');

        // ── Gabungkan semua periode yang ada dalam rentang tanggal ──────────
        $allPeriods = $this->generatePeriods($granularity, $fromUtc, $toUtc);

        return $allPeriods->map(function (string $period) use ($sessionRows, $revenueRows): array {
            $s = $sessionRows->get($period);
            $r = $revenueRows->get($period);

            return [
                'period' => $period,
                'sessions' => $s ? (int) $s['sessions'] : 0,
                'completed' => $s ? (int) $s['completed'] : 0,
                'revenue_idr' => $r ? (int) $r['revenue_idr'] : 0,
            ];
        })->values()->all();
    }

    // =========================================================================
    // PEAK HOURS — heatmap jam puncak
    // =========================================================================

    /**
     * Bangun data jam puncak (heatmap) — jumlah sesi per jam dalam sehari (0–23).
     *
     * Setiap titik data:
     *   - hour     : int (0–23, WIB)
     *   - sessions : int jumlah sesi dimulai pada jam tersebut
     *
     * @return array<int, array{hour: int, sessions: int}>
     */
    private function buildPeakHours(
        Carbon $fromUtc,
        Carbon $toUtc,
        ?string $kioskId
    ): array {
        $match = [
            'created_at' => [
                '$gte' => new UTCDateTime($fromUtc->getTimestampMs()),
                '$lte' => new UTCDateTime($toUtc->getTimestampMs()),
            ],
        ];
        if ($kioskId) {
            $match['kiosk_id'] = $kioskId;
        }

        $pipeline = [
            ['$match' => $match],
            [
                '$group' => [
                    '_id' => [
                        '$hour' => [
                            'date' => '$created_at',
                            'timezone' => self::TIMEZONE,
                        ],
                    ],
                    'sessions' => ['$sum' => 1],
                ],
            ],
            ['$sort' => ['_id' => 1]],
        ];

        $rows = collect(
            Session::raw(fn ($col) => $col->aggregate($pipeline))
        )->keyBy('_id');

        // Pastikan semua 24 jam tersedia (jam tanpa sesi = 0)
        return collect(range(0, 23))->map(function (int $hour) use ($rows): array {
            $row = $rows->get($hour);

            return [
                'hour' => $hour,
                'sessions' => $row ? (int) $row['sessions'] : 0,
            ];
        })->all();
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Hasilkan semua label periode dalam rentang tanggal yang diberikan.
     * Digunakan untuk mengisi titik data yang tidak ada di DB dengan 0.
     *
     * @return Collection<int, string>
     */
    private function generatePeriods(string $granularity, Carbon $fromUtc, Carbon $toUtc): Collection
    {
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $current = $fromUtc->copy()->setTimezone($tz)->startOfDay();
        $end = $toUtc->copy()->setTimezone($tz)->endOfDay();
        $periods = collect();

        while ($current->lte($end)) {
            $label = match ($granularity) {
                'daily' => $current->format('Y-m-d'),
                'weekly' => $current->format('o-\WW'),  // ISO week number
                'monthly' => $current->format('Y-m'),
            };

            if (! $periods->contains($label)) {
                $periods->push($label);
            }

            $current = match ($granularity) {
                'daily' => $current->addDay(),
                'weekly' => $current->addWeek(),
                'monthly' => $current->addMonth(),
            };
        }

        return $periods;
    }
}
