<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware EnsureAdmin
 *
 * Memastikan request dikerjakan oleh pengguna yang sudah login
 * sebagai admin (via Sanctum) DAN punya role 'admin' atau 'superadmin'.
 *
 * Penggunaan:
 *   Route::middleware(['auth:sanctum', 'role.admin'])->group(...)
 *
 * Response:
 *   401 Unauthenticated — jika belum login (ditangani Sanctum sebelumnya)
 *   403 Forbidden       — jika login tapi bukan admin
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Harus sudah diautentikasi (Sanctum middleware berjalan lebih dulu)
        if (! $user) {
            return response()->json([
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'Autentikasi diperlukan.',
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        // User harus berasal dari model AdminUser
        if (! ($user instanceof AdminUser)) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Akses ditolak. Hanya admin yang diizinkan.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        // Harus aktif
        if (! $user->is_active) {
            return response()->json([
                'error' => [
                    'code' => 'ACCOUNT_INACTIVE',
                    'message' => 'Akun admin tidak aktif.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        // Role harus 'admin' atau 'superadmin'
        if (! in_array($user->role, ['admin', 'superadmin'])) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Role tidak memiliki izin yang cukup.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
