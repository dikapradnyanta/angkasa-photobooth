<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi data dashboard ke kiosk milik admin yang login.
 *
 * Admin dengan kiosk_id tidak boleh meminta kiosk lain; kiosk_id tersebut
 * disuntikkan ke request agar controller & cache key memakai scope yang sama.
 * Superadmin / admin lama tanpa kiosk tetap berakses global (null).
 */
class KioskScope
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user();

        if (! $admin instanceof AdminUser) {
            return $next($request);
        }

        $requested = $request->input('kiosk_id');
        if ($requested !== null && ! $admin->canAccessKiosk(is_scalar($requested) ? (string) $requested : null)) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Akses ke kiosk lain tidak diizinkan.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        $scoped = $admin->scopedKioskId();
        if ($scoped !== null) {
            $request->merge(['kiosk_id' => $scoped]);
        }

        return $next($request);
    }
}
