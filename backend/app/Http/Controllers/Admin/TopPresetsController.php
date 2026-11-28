<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TopPresetsRequest;
use App\Models\Preset;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Http\JsonResponse;
use MongoDB\BSON\UTCDateTime;

/**
 * Controller untuk endpoint preset terpopuler — AB-19.
 *
 * GET /api/admin/dashboard/top-presets
 *
 * Mengembalikan daftar preset paling banyak digunakan dalam periode tertentu,
 * diurutkan dari yang terbanyak sesinya. Setiap entri menyertakan:
 *   - preset_id, name, description
 *   - sessions  : jumlah sesi menggunakan preset ini dalam periode
 *   - share_pct : proporsi dari total sesi dalam periode (%)
 *
 * Agregasi langsung dari koleksi photo_sessions (bukan daily_stats)
 * agar selalu fresh dan tidak bergantung pada rollup.
 */
class TopPresetsController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * GET /api/admin/dashboard/top-presets
     *
     * Query params:
     *   period   : week | month | year  (default: month)
     *   limit    : 1–20                 (default: 4)
     *   kiosk_id : string              (opsional, filter per kiosk; disuntikkan middleware)
     */
    public function index(TopPresetsRequest $request): JsonResponse
    {
        $period = $request->input('period', 'month');
        $limit = (int) $request->input('limit', 4);
        $kioskId = $request->input('kiosk_id');

        // Hitung rentang periode dalam WIB → UTC
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $now = Carbon::now($tz);

        [$fromUtc, $toUtc] = match ($period) {
            'week' => [
                $now->copy()->startOfWeek()->utc(),
                $now->copy()->endOfWeek()->utc(),
            ],
            'year' => [
                $now->copy()->startOfYear()->utc(),
                $now->copy()->endOfYear()->utc(),
            ],
            default => [                                     // month
                $now->copy()->startOfMonth()->utc(),
                $now->copy()->endOfMonth()->utc(),
            ],
        };

        $fromMs = new UTCDateTime($fromUtc->getTimestampMs());
        $toMs = new UTCDateTime($toUtc->getTimestampMs());

        // ── Agregasi sesi per preset ─────────────────────────────────────────
        $pipeline = [
            [
                '$match' => array_merge(
                    ['created_at' => ['$gte' => $fromMs, '$lte' => $toMs]],
                    $kioskId !== null ? ['kiosk_id' => $kioskId] : [],
                ),
            ],
            [
                '$group' => [
                    '_id' => '$preset_id',
                    'sessions' => ['$sum' => 1],
                ],
            ],
            ['$sort' => ['sessions' => -1]],
            ['$limit' => $limit],
        ];

        $rows = collect(
            Session::raw(fn ($col) => $col->aggregate($pipeline))
        );

        // Total sesi dalam periode (untuk share_pct)
        $totalQuery = Session::where('created_at', '>=', $fromMs)
            ->where('created_at', '<=', $toMs);

        if ($kioskId !== null) {
            $totalQuery->where('kiosk_id', $kioskId);
        }

        $totalSessions = $totalQuery->count();

        // ── Ambil info preset (nama, deskripsi) ───────────────────────────────
        $presetIds = $rows->pluck('_id')->filter()->values()->all();
        $presets = Preset::whereIn('_id', $presetIds)->get()->keyBy(fn ($p) => (string) $p->_id);

        // ── Susun response ────────────────────────────────────────────────────
        $data = $rows->map(function ($row) use ($presets, $totalSessions) {
            $presetId = (string) $row['_id'];
            $sessions = (int) $row['sessions'];
            $preset = $presets->get($presetId);

            $sharePct = $totalSessions > 0
                ? (float) round($sessions / $totalSessions * 100, 1)
                : 0.0;

            return [
                'preset_id' => $presetId,
                'name' => $preset?->name ?? '(Preset dihapus)',
                'description' => $preset?->description ?? null,
                'sessions' => $sessions,
                'share_pct' => $sharePct,
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'period' => $period,
                'date_from' => $fromUtc->setTimezone($tz)->toDateString(),
                'date_to' => $toUtc->setTimezone($tz)->toDateString(),
                'total_sessions' => $totalSessions,
                'top_presets' => $data,
            ],
        ]);
    }
}
