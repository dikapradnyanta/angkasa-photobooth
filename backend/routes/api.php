<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — AngkasaBooth
|--------------------------------------------------------------------------
|
| Semua route API terdaftar di sini. Auth menggunakan Sanctum token-based.
| Role: admin (login) | client (token sesi, tanpa login)
|
*/

// ─── Health Check ─────────────────────────────────────────────────────────────
Route::get('/health', function () {
    return response()->json([
        'status'  => 'ok',
        'service' => config('app.name'),
        'env'     => config('app.env'),
        'time'    => now()->toIso8601String(),
    ]);
});

// ─── Auth (Admin Login) ───────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    // POST /api/auth/login
    // Route::post('/login', [AuthController::class, 'login']);
});

// ─── Protected Routes (Sanctum) ──────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Sessions
    // Route::apiResource('sessions', SessionController::class);

    // Photos
    // Route::apiResource('photos', PhotoController::class);

    // Presets (Admin only)
    // Route::apiResource('presets', PresetController::class);

    // Assets (Admin only)
    // Route::apiResource('assets', AssetController::class);

    // Payments
    // Route::apiResource('payments', PaymentController::class);
});

// ─── Client (Token-based, tanpa login) ────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('client')->group(function () {
    // Akses sesi via QR token
    // Route::get('/session/{token}', [ClientSessionController::class, 'show']);
});
