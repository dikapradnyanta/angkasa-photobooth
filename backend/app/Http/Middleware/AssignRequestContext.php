<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware AssignRequestContext — AB-31 (log terstruktur).
 *
 * Memberi setiap request sebuah `request_id` (memakai header X-Request-ID dari
 * proxy/klien bila formatnya aman, selain itu dibuat baru) dan membagikannya
 * sebagai context ke SEMUA log selama request berlangsung. `session_id` dan
 * `booth_id` ditambahkan oleh komponen yang mengetahuinya (token client,
 * webhook pembayaran) lewat {@see self::share()}.
 *
 * Header X-Request-ID selalu dikembalikan di response agar mudah ditelusuri.
 */
class AssignRequestContext
{
    public const HEADER = 'X-Request-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header(self::HEADER, '');

        // Hanya terima ID aman (cegah log injection / header injection).
        $requestId = preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming) === 1
            ? $incoming
            : (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        self::share(['request_id' => $requestId]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    /**
     * Tambahkan context (mis. session_id, booth_id) ke semua log request ini.
     *
     * @param  array<string, scalar|null>  $context
     */
    public static function share(array $context): void
    {
        Log::shareContext(array_filter($context, fn ($v) => $v !== null && $v !== ''));
    }
}
