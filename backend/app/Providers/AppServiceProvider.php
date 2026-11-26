<?php

namespace App\Providers;

use App\Contracts\StorageInterface;
use App\Events\SessionStatusChanged;
use App\Listeners\UpdateDailyStatOnStatusChange;
use App\Models\PersonalAccessToken;
use App\Services\CloudinaryStorageService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StorageInterface::class, CloudinaryStorageService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan custom PersonalAccessToken berbasis MongoDB
        // agar Sanctum token tersimpan di Atlas, bukan SQLite/MySQL
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // ── Event–Listener mapping (AB-16) ───────────────────────────────────
        // SessionStatusChanged → rekonstruksi daily_stats secara idempoten
        Event::listen(
            SessionStatusChanged::class,
            UpdateDailyStatOnStatusChange::class,
        );

        $this->configureRateLimiting();
    }

    /**
     * Rate limiting — AB-29.
     *
     * Batas dapat diubah lewat env (RATE_LIMIT_*), default aman untuk produksi.
     *  - login   : anti brute-force (per email+IP dan per IP)
     *  - public  : endpoint publik tanpa auth (share link) per IP
     *  - client  : endpoint client berbasis share_token per token+IP
     *  - webhook : notifikasi Midtrans per IP (longgar agar notifikasi sah tidak terblokir)
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : 'invalid';

            return [
                Limit::perMinute((int) env('RATE_LIMIT_LOGIN', 5))->by($email.'|'.$request->ip()),
                Limit::perMinute((int) env('RATE_LIMIT_LOGIN_IP', 20))->by('ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('public', function (Request $request) {
            return Limit::perMinute((int) env('RATE_LIMIT_PUBLIC', 60))->by($request->ip());
        });

        RateLimiter::for('client', function (Request $request) {
            $token = $request->header('X-Client-Token') ?? $request->query('share_token');
            $token = is_string($token) ? $token : 'none';

            return Limit::perMinute((int) env('RATE_LIMIT_CLIENT', 120))->by(sha1($token).'|'.$request->ip());
        });

        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute((int) env('RATE_LIMIT_WEBHOOK', 300))->by($request->ip());
        });
    }
}
