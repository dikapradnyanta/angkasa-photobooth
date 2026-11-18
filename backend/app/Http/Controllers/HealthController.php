<?php

namespace App\Http\Controllers;

use App\Services\HealthChecker;
use Illuminate\Http\JsonResponse;

/**
 * HealthController — AB-31.
 *
 *   GET /api/health        — liveness (aplikasi hidup; tidak menyentuh dependensi)
 *   GET /api/health/ready  — readiness (cek database & cache; 503 bila ada yang gagal)
 */
class HealthController extends Controller
{
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => config('app.name'),
            'env' => config('app.env'),
            'time' => now()->toIso8601String(),
        ]);
    }

    public function ready(HealthChecker $health): JsonResponse
    {
        $checks = $health->checks();
        $ok = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => array_map(fn (bool $v) => $v ? 'ok' : 'fail', $checks),
            'time' => now()->toIso8601String(),
        ], $ok ? 200 : 503);
    }
}
