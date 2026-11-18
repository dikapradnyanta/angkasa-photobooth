<?php

use App\Http\Controllers\Admin\PresetController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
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
Route::prefix('auth')->group(function () {

    // ── Login Email + Password ────────────────────────────────────
    // POST /api/auth/login
    Route::post('/login', [AdminLoginController::class, 'login']);

    // ── Google OAuth ──────────────────────────────────────────────
    // GET  /api/auth/google/redirect — redirect ke halaman consent Google
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');

    // GET  /api/auth/google/callback — Google panggil balik setelah consent
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    // ── GET /api/auth/me — profil admin (butuh auth) ──────────────
    Route::middleware('auth:sanctum')->get('/me', [GoogleAuthController::class, 'me']);
});

// ─── Admin Routes (auth:sanctum + role.admin) ─────────────────────────────────
Route::middleware(['auth:sanctum', 'role.admin'])->prefix('admin')->group(function () {

    // Profil admin (alias dari /auth/me, untuk backward compat)
    Route::get('/me', function (Request $request) {
        return response()->json(['data' => $request->user()->toProfileArray()]);
    });

    // POST /api/admin/logout
    Route::post('/logout', [AdminLoginController::class, 'logout']);

    // ── Sessions management ──────────────────────────────────────
    // Route::apiResource('sessions', SessionController::class);

    // ── Presets management ───────────────────────────────────────
    Route::apiResource('presets', PresetController::class);
    Route::post('presets/{id}/duplicate', [PresetController::class, 'duplicate']);

    // ── Assets management ────────────────────────────────────────
    // Route::apiResource('assets', AssetController::class);

    // ── Payments ─────────────────────────────────────────────────
    // Route::get('payments', [PaymentController::class, 'index']);
});

// ─── Client Routes (share_token — tanpa login) ────────────────────────────────
Route::middleware('client.token')->prefix('client')->group(function () {

    // GET /api/client/session — info sesi dari share_token
    Route::get('/session', function (Request $request) {
        $session = $request->attributes->get('client_session');

        return response()->json(['data' => $session]);
    });

    // ── Decoration ───────────────────────────────────────────────
    // Route::get('/session/decoration', [ClientDecorationController::class, 'show']);
    // Route::patch('/session/decoration', [ClientDecorationController::class, 'update']);
});
