<?php

use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AuthHandoffController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\LiveStatusController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PresetController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SummaryController;
use App\Http\Controllers\Admin\TopPresetsController;
use App\Http\Controllers\Admin\TrendController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\HandoffController;
use App\Http\Controllers\Booth\BoothController;
use App\Http\Controllers\Client\ClientDecorationController;
use App\Http\Controllers\Client\ClientHandoffController;
use App\Http\Controllers\Client\ClientInvoiceController;
use App\Http\Controllers\Client\ClientPaymentController;
use App\Http\Controllers\Client\ClientSessionController;
use App\Http\Controllers\Contract\DashboardController as ContractDashboardController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — AngkasaBooth
|--------------------------------------------------------------------------
|
| Otorisasi:
|   - Admin: auth:sanctum + role.admin
|   - Client (pengunjung): client.token (share_token, tanpa login)
|
| Semua endpoint di bawah /api (prefix otomatis dari bootstrap/app.php)
|
*/

// ─── Midtrans Webhook (public, dikunci via signature SHA-512) ─────────────────
// Tidak pakai auth middleware — Midtrans mengirim notifikasi tanpa Bearer token.
// Keamanan dijamin lewat verifikasi HMAC-SHA512 di dalam controller.
// Dua path dipakai: path lama (/webhooks/midtrans) dan path yang dipakai di dashboard Sandbox.
Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->middleware('throttle:webhook');
Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle'])->middleware('throttle:webhook');

// ─── Share Link — Tautan Unduh Foto Berbatas Waktu (AB-15) ───────────────────
// Public endpoint — keamanan via share_token 32 char yang tidak bisa ditebak.
// 410 Gone jika tautan expired (> 24 jam sejak sesi DONE).
Route::get('/share/{token}', [ShareController::class, 'show'])->middleware('throttle:public');

// ─── Health Check (public) ────────────────────────────────────────────────────
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => config('app.name'),
        'env' => config('app.env'),
        'time' => now()->toIso8601String(),
    ]);
});

// ─── Auth (public) ────────────────────────────────────────────────────────────
Route::prefix('auth')->middleware('throttle:login')->group(function () {
    // POST /api/auth/register — registrasi admin booth baru (FR-001)
    Route::post('/register', [AdminLoginController::class, 'register']);

    // POST /api/auth/login — login admin, return Sanctum token
    Route::post('/login', [AdminLoginController::class, 'login']);

    // POST /api/auth/logout — logout, revoke token aktif (butuh auth)
    Route::middleware('auth:sanctum')->post('/logout', [AdminLoginController::class, 'logout']);

    // ── Google OAuth ──────────────────────────────────────────────
    // GET  /api/auth/google/redirect — redirect ke halaman consent Google
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');

    // GET  /api/auth/google/callback — Google panggil balik setelah consent
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    // Tukar kode handoff sekali pakai menjadi token (dashboard/booth/decoration)
    Route::post('/handoff/exchange', [HandoffController::class, 'exchange']);

    // ── GET /api/auth/me — profil admin (butuh auth) ──────────────
    Route::middleware('auth:sanctum')->get('/me', [GoogleAuthController::class, 'me']);
});

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AdminLoginController::class, 'register'])->middleware('throttle:login');
    Route::post('auth/login', [AdminLoginController::class, 'login'])->middleware('throttle:login');
});

Route::prefix('v1')->middleware(['auth:sanctum', 'role.admin', 'token.ability:admin,superadmin'])->group(function () {
    Route::post('session/{id}', [ContractDashboardController::class, 'syncPhotos'])->middleware('throttle:60,1');
    Route::get('session/{id}', [ContractDashboardController::class, 'sessionPhotos'])->middleware('throttle:60,1');
    Route::middleware(['kiosk.scope', 'dashboard.cache'])->get('dashboard', [ContractDashboardController::class, 'summary']);
    Route::get('sessions', [ContractDashboardController::class, 'sessions']);
    Route::get('sessions/{id}', [ContractDashboardController::class, 'sessionDetail']);
    Route::get('presets', [ContractDashboardController::class, 'presets']);
    Route::get('assets', [ContractDashboardController::class, 'assets']);
    Route::get('booths/me', [ContractDashboardController::class, 'booth']);
    Route::put('booths/me', [ContractDashboardController::class, 'updateBooth']);
});

// ─── Admin Routes (auth:sanctum + role.admin + ability) ───────────────────────
Route::middleware(['auth:sanctum', 'role.admin', 'token.ability:admin,superadmin'])->prefix('admin')->group(function () {

    // Profil admin (alias dari /auth/me, untuk backward compat)
    Route::get('/me', function (Request $request) {
        return response()->json(['data' => $request->user()->toProfileArray()]);
    });

    // POST /api/admin/logout — alias backward-compatible
    Route::post('/logout', [AdminLoginController::class, 'logout']);

    // Buat kode handoff sekali pakai untuk app lain
    Route::post('/auth/handoff', [AuthHandoffController::class, 'create']);

    // ── Sessions management ──────────────────────────────────────
    // Route::apiResource('sessions', SessionController::class);

    // ── Presets management ───────────────────────────────────────
    // Idempotency-Key pada POST agar duplikat request tidak membuat preset ganda
    Route::post('presets', [PresetController::class, 'store'])->middleware('idempotency');
    Route::get('presets', [PresetController::class, 'index']);
    Route::get('presets/{id}', [PresetController::class, 'show']);
    Route::put('presets/{id}', [PresetController::class, 'update']);
    Route::delete('presets/{id}', [PresetController::class, 'destroy']);
    Route::post('presets/{id}/duplicate', [PresetController::class, 'duplicate'])->middleware('idempotency');

    // ── Sessions management (AB-13 + AB-20) ─────────────────────────
    // PENTING: route statis harus di atas {id} agar tidak konflik routing
    // Idempotency-Key pada POST sessions mencegah sesi ganda akibat retry
    Route::post('sessions', [SessionController::class, 'store'])->middleware('idempotency');
    // AB-20: cursor pagination — Sesi Terbaru & Riwayat (harus di atas {id})
    Route::get('sessions/list', [SessionController::class, 'listCursor']);
    // AB-23: Live-status polling — snapshot sesi aktif (harus di atas {id})
    Route::middleware('kiosk.scope')->get('sessions/live-status', [LiveStatusController::class, 'index']);
    Route::get('sessions', [SessionController::class, 'index']);
    Route::get('sessions/{id}', [SessionController::class, 'show']);
    Route::patch('sessions/{id}/status', [SessionController::class, 'updateStatus']);
    Route::patch('sessions/{id}/price', [SessionController::class, 'updatePrice']);
    Route::patch('sessions/{id}/decoration-lock', [SessionController::class, 'updateDecorationLock']);
    Route::post('sessions/{id}/print-retry', [SessionController::class, 'printRetry'])->middleware('idempotency');
    Route::post('sessions/{id}/force-release', [SessionController::class, 'forceRelease']);
    Route::delete('sessions/{id}', [SessionController::class, 'destroy']);
    // Assets management (AB-12 / FR-004)
    Route::post('assets', [AssetController::class, 'store'])->middleware('idempotency');
    Route::get('assets', [AssetController::class, 'index']);
    Route::get('assets/{id}', [AssetController::class, 'show']);
    Route::match(['put', 'patch'], 'assets/{id}', [AssetController::class, 'update']);
    Route::delete('assets/{id}', [AssetController::class, 'destroy']);

    // ── Payments ─────────────────────────────────────────────────
    // Idempotency-Key WAJIB pada charge — double charge harus dicegah
    Route::post('payments/charge', [PaymentController::class, 'charge'])->middleware('idempotency');
    Route::get('payments', [PaymentController::class, 'index']);
    Route::get('payments/{id}', [PaymentController::class, 'show']);
    Route::post('payments/{id}/cancel', [PaymentController::class, 'cancel'])->middleware('idempotency');
    Route::get('payments/{id}/status', [PaymentController::class, 'checkStatus']);

    // ── Dashboard Analytics ───────────────────────────────────────
    // AB-17: 3 kartu statistik (sesi, pendapatan, selesai) — snapshot hari ini
    Route::middleware(['kiosk.scope', 'dashboard.cache'])->group(function () {
        Route::get('dashboard/summary', [SummaryController::class, 'index']);
        Route::get('dashboard/trend', [TrendController::class, 'index']);
        Route::get('dashboard/top-presets', [TopPresetsController::class, 'index']);
    });

    // ── Settings (AB-21) ─────────────────────────────────────────
    // PENTING: route statis (settings tanpa param) harus di atas {key}
    Route::get('settings', [SettingController::class, 'index']);
    // {key} bisa mengandung titik (dot) — gunakan where untuk allow dot
    Route::get('settings/{key}', [SettingController::class, 'show'])->where('key', '[a-zA-Z0-9._\-]+');
    Route::put('settings/{key}', [SettingController::class, 'upsert'])->where('key', '[a-zA-Z0-9._\-]+');
    Route::delete('settings/{key}', [SettingController::class, 'destroy'])->where('key', '[a-zA-Z0-9._\-]+');

    // ── Invoices (AB-14) ─────────────────────────────────────────
    // PENTING: route by-session harus di atas {id} agar tidak konflik routing
    Route::get('invoices/by-session/{sessionId}', [InvoiceController::class, 'bySession']);
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::get('invoices/{id}', [InvoiceController::class, 'show']);
    Route::post('invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid'])->middleware('idempotency');
    Route::post('invoices/{id}/refund', [InvoiceController::class, 'refund'])->middleware('idempotency');
    Route::post('invoices/{id}/cancel', [InvoiceController::class, 'cancel'])->middleware('idempotency');
});

// ─── Booth Routes (token handoff dengan ability 'booth') ──────────────────────
Route::prefix('booth')->middleware(['auth:sanctum', 'role.admin', 'token.ability:booth'])->group(function () {
    Route::get('/presets', [BoothController::class, 'presets']);
    Route::get('/me', [BoothController::class, 'me']);
    Route::post('/heartbeat', [BoothController::class, 'heartbeat']);
    Route::get('/sessions/current', [BoothController::class, 'currentSession']);
    Route::post('/sessions', [BoothController::class, 'storeSession'])->middleware('idempotency');
    Route::post('/sessions/{session}/release', [BoothController::class, 'releaseSession'])->middleware('idempotency');
});

// ─── Client Routes (share_token — tanpa login) ────────────────────────────────
// Diakses pengunjung via QR code. Hanya bisa mengakses sesi miliknya sendiri.
// 401 jika token tidak ada, 403 jika token tidak valid, 410 jika sesi expired.
Route::middleware('throttle:client')->post('/client/handoff/exchange', [ClientHandoffController::class, 'exchange']);

Route::middleware(['throttle:client', 'client.token'])->prefix('client')->group(function () {

    // GET /api/client/session — info sesi dari share_token
    Route::get('/session', [ClientSessionController::class, 'show']);
    Route::patch('/session/photos', [ClientSessionController::class, 'savePhotos']);

    // Payment client — tetap memakai share_token yang sama
    Route::post('/payments/charge', [ClientPaymentController::class, 'charge'])->middleware('idempotency');
    Route::get('/payments/status', [ClientPaymentController::class, 'status']);

    // Decoration
    Route::get('/session/decoration', [ClientDecorationController::class, 'show']);
    Route::patch('/session/decoration', [ClientDecorationController::class, 'update']);
    Route::post('/session/decoration/lock', [ClientDecorationController::class, 'lock']);

    // Invoice status (AB-14) — client cek status tagihan sesi mereka
    Route::get('/session/invoice', [ClientInvoiceController::class, 'show']);
});
