<?php

namespace App\Http\Middleware;

use App\Models\Session;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware EnsureClientToken
 *
 * Memvalidasi share_token dari pengunjung/client di header atau URL parameter.
 * Token dicocokkan ke sesi di database. Jika valid, objek Session di-inject
 * ke request sebagai `$request->client_session` agar controller bisa pakai.
 *
 * Penggunaan:
 *   Route::middleware('client.token')->prefix('client')->group(...)
 *
 * Token dikirim via:
 *   Header: X-Client-Token: <token>
 *   ATAU query param: ?share_token=<token>
 *
 * Response:
 *   401 — jika token tidak ada
 *   403 — jika token tidak valid / sesi tidak ditemukan
 *   410 Gone — jika sesi sudah expired atau cancelled
 */
class EnsureClientToken
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ambil token dari header atau query param
        $token = $request->header('X-Client-Token')
            ?? $request->query('share_token');

        if (! $token) {
            return response()->json([
                'error' => [
                    'code' => 'TOKEN_MISSING',
                    'message' => 'Share token diperlukan (header X-Client-Token atau query share_token).',
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Cari sesi berdasarkan share_token
        $session = Session::byShareToken($token)->first();

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'TOKEN_INVALID',
                    'message' => 'Share token tidak valid atau sesi tidak ditemukan.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        // Cek apakah sesi masih bisa diakses
        if (in_array($session->status, ['EXPIRED', 'CANCELLED'])) {
            return response()->json([
                'error' => [
                    'code' => 'SESSION_ENDED',
                    'message' => 'Sesi sudah berakhir dan tidak bisa diakses.',
                ],
            ], Response::HTTP_GONE);
        }

        // Inject session ke request agar bisa digunakan di controller
        $request->merge(['client_session' => $session]);

        // Juga simpan di attributes untuk akses via helper
        $request->attributes->set('client_session', $session);

        return $next($request);
    }
}
