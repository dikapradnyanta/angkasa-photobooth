<?php

namespace App\Providers;

use App\Contracts\StorageInterface;
use App\Events\SessionStatusChanged;
use App\Listeners\UpdateDailyStatOnStatusChange;
use App\Models\PersonalAccessToken;
use App\Services\CloudinaryStorageService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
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
    }
}
