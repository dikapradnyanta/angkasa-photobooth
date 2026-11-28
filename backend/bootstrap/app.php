<?php

use App\Http\Middleware\AddLogContext;
use App\Http\Middleware\CacheDashboardResponse;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureClientToken;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\EnsureTokenAbility;
use App\Http\Middleware\KioskScope;
use App\Http\Middleware\SanitizeApiInput;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Auto-discovery masih mendaftarkan listener daily_stats meski registrasi manual dihapus.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // ─── API Middleware Aliases ─────────────────────────────────
        $middleware->alias([
            // Cek role admin (dijalankan setelah auth:sanctum)
            'role.admin' => EnsureAdmin::class,

            // Validasi share_token sesi client (tanpa auth Sanctum)
            'client.token' => EnsureClientToken::class,

            // Idempotensi untuk mutasi kritis — AB-10
            'idempotency' => EnsureIdempotency::class,

            'token.ability' => EnsureTokenAbility::class,

            'dashboard.cache' => CacheDashboardResponse::class,

            // Isolasi kiosk untuk endpoint dashboard yang menerima kiosk_id
            'kiosk.scope' => KioskScope::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => response()->json([
            'error' => [
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi diperlukan. Silakan login terlebih dahulu.',
            ],
        ], 401));

        // AB-89: tolak operator injection & bersihkan XSS di semua route /api
        $middleware->api(append: [
            SanitizeApiInput::class,
            AddLogContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // ─── AB-10: Format Error Seragam ─────────────────────────────────────
        // Semua error di route /api/* atau request JSON → JSON response

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // ── Validasi (422 Unprocessable Entity) ──────────────────────────────
        // Tangkap ValidationException bawaan Laravel dan format ulang ke konvensi API.
        // Default Laravel: {"message": "...", "errors": {"field": ["msg"]}}
        // Konvensi AngkasaBooth: {"error": {"code": "VALIDATION_ERROR", "message": "...", "fields": {...}}}
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Data yang dikirim tidak valid.',
                        'fields' => $e->errors(),
                    ],
                ], 422);
            }
        });

        // ── Autentikasi (401 Unauthorized) ───────────────────────────────────
        // Tangkap kegagalan autentikasi (token tidak ada / invalid / expired).
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Autentikasi diperlukan. Silakan login terlebih dahulu.',
                    ],
                ], 401);
            }
        });

        // ── Route tidak ditemukan (404 Not Found) ────────────────────────────
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'Endpoint atau resource tidak ditemukan.',
                    ],
                ], 404);
            }
        });

        // ── HTTP Exception generik (403, 405, 429, dll.) ─────────────────────
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $statusCode = $e->getStatusCode();

                $codeMap = [
                    403 => 'FORBIDDEN',
                    405 => 'METHOD_NOT_ALLOWED',
                    429 => 'TOO_MANY_REQUESTS',
                    500 => 'SERVER_ERROR',
                ];

                return response()->json([
                    'error' => [
                        'code' => $codeMap[$statusCode] ?? 'HTTP_ERROR',
                        'message' => $e->getMessage() ?: "HTTP {$statusCode} error.",
                    ],
                ], $statusCode, $e->getHeaders());
            }
        });
    })->create();
