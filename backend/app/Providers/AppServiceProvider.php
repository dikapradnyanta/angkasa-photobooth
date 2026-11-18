<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan custom PersonalAccessToken berbasis MongoDB
        // agar Sanctum token tersimpan di Atlas, bukan SQLite/MySQL
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
