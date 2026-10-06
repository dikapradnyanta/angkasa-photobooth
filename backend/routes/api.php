<?php

use App\Http\Controllers\Admin\PresetController;
use App\Http\Controllers\Auth\AdminLoginController;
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
    // POST /api/auth/login — login admin, return Sanctum token
    Route::post('/login', [AdminLoginController::class, 'login']);
});

// ─── Admin Routes (auth:sanctum + role.admin) ─────────────────────────────────
// Semua route di sini hanya bisa diakses admin yang terautentikasi.
// 401 jika belum login, 403 jika bukan admin.
Route::middleware(['auth:sanctum', 'role.admin'])->prefix('admin')->group(function () {

    // Profil admin yang sedang login
    Route::get('/me', function (Request $request) {
        return response()->json(['data' => $request->user()]);
    });

    // POST /api/auth/logout (butuh autentikasi)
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
// Diakses pengunjung via QR code. Hanya bisa mengakses sesi miliknya sendiri.
// 401 jika token tidak ada, 403 jika token tidak valid, 410 jika sesi expired.
Route::middleware('client.token')->prefix('client')->group(function () {

    // GET /api/client/session — info sesi dari share_token
    Route::get('/session', function (Request $request) {
        $session = $request->attributes->get('client_session');

        return response()->json(['data' => $session]);
    });

    // ── Decoration ───────────────────────────────────────────────
    // GET  /api/client/session/decoration  — ambil data dekorasi
    // PATCH /api/client/session/decoration — update layer dekorasi
    // Route::get('/session/decoration', [ClientDecorationController::class, 'show']);
    // Route::patch('/session/decoration', [ClientDecorationController::class, 'update']);
});
