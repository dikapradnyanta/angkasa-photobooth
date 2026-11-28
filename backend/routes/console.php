<?php

use App\Console\Commands\ExpireStaleSessions;
use App\Console\Commands\PurgeExpiredPhotos;
use App\Console\Commands\ReconcileDailyStats;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── AB-26: Expire sesi & payment stale ───────────────────────────────────────
// Jalankan tiap 5 menit agar kiosk tidak terkunci oleh sesi/payment mati.
Schedule::command(ExpireStaleSessions::class)
    ->everyFiveMinutes()
    ->onOneServer()
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/expire-stale-sessions.log'));

// ─── AB-26: Rekonsiliasi rollup harian jam 00:15 WIB ─────────────────────────
// Recompute daily_stats kemarin agar konsisten meski ada event yang terlewat.
// 00:15 WIB = 17:15 UTC (UTC+7)
Schedule::command(ReconcileDailyStats::class)
    ->dailyAt('17:15')   // UTC — setara 00:15 WIB
    ->onOneServer()
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/reconcile-daily-stats.log'));

// ─── AB-87: Job Retensi Foto (hapus foto expired dari Cloudinary) ─────────────
// Jalankan setiap hari jam 02:00 pagi WIB (19:00 UTC).
Schedule::command(PurgeExpiredPhotos::class)
    ->dailyAt('19:00')   // UTC — setara 02:00 WIB
    ->onOneServer()
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/purge-expired-photos.log'));
