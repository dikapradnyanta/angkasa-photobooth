<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureClientToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ─── API Middleware Aliases ─────────────────────────────────
        $middleware->alias([
            // Cek role admin (dijalankan setelah auth:sanctum)
            'role.admin' => EnsureAdmin::class,

            // Validasi share_token sesi client (tanpa auth Sanctum)
            'client.token' => EnsureClientToken::class,
        ]);

        // ─── Sanctum stateful domains untuk SPA ────────────────────
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di route /api/* atau request JSON → JSON response
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
