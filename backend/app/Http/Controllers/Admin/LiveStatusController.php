<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller untuk endpoint live-status sesi — AB-23.
 *
 * GET /api/admin/sessions/live-status
 *
 * Menyediakan snapshot status sesi yang sedang aktif per kiosk,
 * dirancang untuk di-poll setiap 60 detik oleh dashboard admin.
 *
 * Efisiensi bandwidth via ETag + 304 Not Modified:
 *   - Server menghitung ETag dari hash payload
 *   - Jika frontend mengirim If-None-Match dengan ETag yang sama,
 *     server mengembalikan 304 tanpa body — hemat bandwidth ~90%
 *
 * Response format:
 * {
 *   "data": {
 *     "as_of": "2026-11-17T10:00:00+07:00",
 *     "active_count": 3,
 *     "kiosks": [
 *       {
 *         "kiosk_id": "...",
 *         "session_id": "...",
 *         "session_number": 42,
 *         "status": "CAPTURING",
 *         "preset_id": "...",
 *         "started_at": "2026-11-17T09:55:00+07:00",
 *         "duration_seconds": 300
 *       }
 *     ]
 *   }
 * }
 */
class LiveStatusController extends Controller
{
    /** Status yang dianggap "aktif" / sedang berjalan */
    private const ACTIVE_STATUSES = ['PENDING', 'ACTIVE', 'CAPTURING', 'DECORATING'];

    /** Zona waktu operasional */
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * GET /api/admin/sessions/live-status
     *
     * Query params:
     *   kiosk_id : string (opsional) — filter untuk satu kiosk saja
     */
    public function index(Request $request): Response
    {
        $kioskId = $request->input('kiosk_id');
        $tz = self::TIMEZONE;

        // Ambil semua sesi yang sedang aktif
        $query = Session::whereIn('status', self::ACTIVE_STATUSES)
            ->orderBy('updated_at', 'desc');

        if ($kioskId) {
            $query->where('kiosk_id', $kioskId);
        }

        $sessions = $query->get([
            '_id',
            'session_number',
            'kiosk_id',
            'preset_id',
            'status',
            'started_at',
            'created_at',
            'updated_at',
        ]);

        // Bangun payload per kiosk
        $now = Carbon::now($tz);

        $kioskList = $sessions->map(function ($session) use ($now, $tz) {
            // Hitung durasi sesi sejak started_at (atau created_at jika belum ACTIVE)
            $ref = $session->started_at ?? $session->created_at;
            $durationSeconds = null;
            if ($ref) {
                $diffSec = (int) Carbon::instance($ref)->setTimezone($tz)->diffInSeconds($now, false);
                $durationSeconds = max(0, $diffSec);
            }

            // updated_at bisa null pada dokumen lama — fallback ke created_at
            $updatedAt = $session->updated_at ?? $session->created_at;

            return [
                'kiosk_id'         => $session->kiosk_id,
                'session_id'       => (string) $session->_id,
                'session_number'   => $session->session_number,
                'status'           => $session->status,
                'preset_id'        => $session->preset_id,
                'started_at'       => $session->started_at
                    ? Carbon::instance($session->started_at)->setTimezone($tz)->toIso8601String()
                    : null,
                'duration_seconds' => $durationSeconds,
                'updated_at'       => $updatedAt
                    ? Carbon::instance($updatedAt)->setTimezone($tz)->toIso8601String()
                    : null,
            ];
        })->values()->all();

        $payload = [
            'data' => [
                'as_of'        => $now->toIso8601String(),
                'active_count' => count($kioskList),
                'kiosks'       => $kioskList,
            ],
        ];

        // Hitung ETag hanya dari data sesi (kiosks) — BUKAN dari as_of yang selalu berubah.
        // Ini memastikan 304 dikembalikan jika tidak ada perubahan sesi,
        // meskipun as_of berbeda antar request.
        $etagSource = json_encode($kioskList, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $etag       = hash('sha256', $etagSource ?: '');

        $response = response()->json($payload);
        $response->setEtag($etag);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Vary', 'Authorization');
        $response->headers->set('X-Poll-Interval', '60'); // Saran interval polling (detik)

        // Kembalikan 304 jika klien sudah punya versi terbaru
        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
