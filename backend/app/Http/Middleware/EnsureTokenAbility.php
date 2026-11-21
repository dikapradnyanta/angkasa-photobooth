<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan token Sanctum yang dipakai memiliki ability tertentu.
 *
 * Dipakai untuk membatasi token hasil handoff (misalnya token booth)
 * agar tidak bisa memanggil endpoint admin penuh.
 */
class EnsureTokenAbility
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token) {
            return response()->json([
                'error' => [
                    'code' => 'TOKEN_MISSING',
                    'message' => 'Token akses tidak ditemukan.',
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $tokenAbilities = $token->abilities ?? [];

        if ($tokenAbilities !== [] && ! in_array('*', $tokenAbilities, true)) {
            foreach ($abilities as $ability) {
                if ($token->can($ability)) {
                    return $next($request);
                }
            }

            return response()->json([
                'error' => [
                    'code' => 'INSUFFICIENT_ABILITY',
                    'message' => 'Token ini tidak memiliki salah satu izin: '.implode(', ', $abilities).'.',
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
