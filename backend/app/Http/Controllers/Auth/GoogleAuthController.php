<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Kiosk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Controller untuk autentikasi Google OAuth admin AngkasaBooth.
 *
 * Alur:
 *   1. GET  /api/auth/google/redirect  — redirect ke halaman consent Google
 *   2. GET  /api/auth/google/callback  — Google redirect balik, kita proses
 *      → Cari AdminUser via email. Jika tidak ada: auto-register sebagai operator booth beserta kiosk
 *      → Jika ada: buat/perbarui google_id, buat Sanctum token, redirect ke frontend
 *
 * GET /api/auth/me — return profil admin yang sedang login (auth:sanctum)
 */
class GoogleAuthController extends Controller
{
    /**
     * Redirect admin ke halaman OAuth Google.
     * Frontend memanggil endpoint ini, lalu redirect browser ke Google.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->stateless()
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Tangani callback dari Google setelah admin memberi consent.
     * Google mengirim code → kita tukar dengan user info.
     */
    public function callback(Request $request): RedirectResponse|JsonResponse
    {
        // Jika Google mengirim error (user cancel, dll.)
        if ($request->has('error')) {
            $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5174'), '/');

            return redirect("{$frontendUrl}/admin/login?error=google_cancelled");
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'GOOGLE_AUTH_FAILED',
                    'message' => 'Gagal memproses autentikasi Google. Coba lagi.',
                ],
            ], 500);
        }

        // Cari AdminUser berdasarkan email Google
        // Jika belum ada, auto-register sebagai admin booth baru
        $admin = AdminUser::where('email', $googleUser->getEmail())->first();

        if (! $admin) {
            $admin = AdminUser::create([
                'name' => $googleUser->getName() ?: 'Admin Booth',
                'email' => $googleUser->getEmail(),
                'role' => 'admin',
                'is_active' => true,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);

            Kiosk::forAdmin($admin);
        } else {
            if (! $admin->is_active) {
                $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5174'), '/');

                return redirect("{$frontendUrl}/admin/login?error=account_inactive&email=".urlencode($googleUser->getEmail()));
            }

            // Update atau simpan Google ID dan avatar
            $admin->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'name' => $admin->name ?: $googleUser->getName(),
            ]);

            Kiosk::forAdmin($admin);
        }

        // Hapus token lama agar hanya satu sesi aktif per admin
        $admin->tokens()->delete();

        // Kirim kode handoff sekali pakai, bukan token asli di URL.
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5174'), '/');
        $code = Str::random(40);
        $state = Str::random(32);

        Cache::put('auth:handoff:'.$code, [
            'admin_id' => (string) $admin->_id,
            'audience' => 'dashboard',
            'state' => $state,
        ], now()->addSeconds(60));

        return redirect("{$frontendUrl}/auth/callback?code={$code}&state={$state}");
    }

    /**
     * GET /api/auth/me — return profil admin yang sedang login.
     * Membutuhkan: middleware auth:sanctum
     */
    public function me(Request $request): JsonResponse
    {
        /** @var AdminUser $admin */
        $admin = $request->user();

        return response()->json([
            'data' => $admin->toProfileArray(),
        ]);
    }
}
