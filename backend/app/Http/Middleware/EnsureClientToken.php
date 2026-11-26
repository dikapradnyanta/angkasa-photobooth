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
 *   401 — jika token tidak ada (TOKEN_MISSING)
 *   403 — jika token tidak valid / sesi tidak ditemukan (TOKEN_INVALID)
 *   410 Gone — jika sesi tidak bisa diakses:
 *              - SESSION_NOT_STARTED : status PENDING (sesi belum dimulai)
 *              - SESSION_ENDED       : status DONE / EXPIRED / CANCELLED
 *              (kecuali GET status pembayaran/invoice: ini tetap readable
 *               setelah sesi terminal agar client bisa melihat "lunas")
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

        if ($session->share_link_expires_at && $session->share_link_expires_at->isPast()) {
            return response()->json([
                'error' => [
                    'code' => 'SHARE_LINK_EXPIRED',
                    'message' => 'Tautan sesi sudah kedaluwarsa.',
                ],
            ], Response::HTTP_GONE);
        }

        // Cek apakah sesi masih bisa diakses oleh client.
        // Terminal states (DONE, EXPIRED, CANCELLED) → 410 Gone, kecuali
        // endpoint pembayaran yang hanya membaca status sesi milik sendiri.
        // PENDING → sesi belum dimulai, belum bisa diakses client
        $isPaymentStatusRead = $session->isTerminal()
            && $request->isMethod('GET')
            && $request->is('api/client/payments/status', 'api/client/session/invoice');

        if (! $isPaymentStatusRead && ! $session->isAccessible()) {
            $code = $session->isTerminal() ? 'SESSION_ENDED' : 'SESSION_NOT_STARTED';
            $message = $session->isTerminal()
                ? 'Sesi sudah berakhir dan tidak bisa diakses.'
                : 'Sesi belum dimulai.';

            return response()->json([
                'error' => [
                    'code' => $code,
                    'message' => $message,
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
