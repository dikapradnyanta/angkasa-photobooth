<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware SanitizeApiInput — AB-89 (hardening XSS & NoSQL injection).
 *
 * 1. Operator injection (MongoDB): request ditolak 400 `INVALID_INPUT` bila
 *    ada key input (query/body, nested) yang diawali `$` (mis. `kiosk_id[$ne]=x`,
 *    `{"decoration_data": {"$where": "..."}}`), atau bila query-string berisi
 *    array/objek (tidak ada endpoint yang memakai array di query-string).
 * 2. XSS: semua string pada body request (POST/PUT/PATCH/DELETE) dibersihkan
 *    dari tag HTML (`<script>` beserta isinya, lalu `strip_tags`) sebelum
 *    sampai ke controller, sehingga tidak tersimpan di database.
 *
 * Dikecualikan dari sanitasi: field kredensial/signature & endpoint webhook
 * (payload pihak ketiga harus utuh agar signature valid).
 */
class SanitizeApiInput
{
    /** Key yang tidak boleh diubah isinya (kredensial / signature). */
    private const SKIP_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'signature_key',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Webhook pihak ketiga: payload dibiarkan utuh (diverifikasi via signature).
        if ($request->is('api/webhooks/*')) {
            return $next($request);
        }

        // 1) Query-string: tidak boleh array/objek (cegah ?field[$ne]=x)
        foreach ($request->query() as $value) {
            if (is_array($value)) {
                return $this->invalid('Parameter query tidak valid.');
            }
        }

        // 2) Key berawalan `$` di body (nested) → operator injection
        if ($this->hasOperatorKey($request->all())) {
            return $this->invalid('Input mengandung operator yang tidak diizinkan.');
        }

        // 3) Sanitasi XSS untuk body
        if (! $request->isMethodSafe()) {
            $bag = $request->isJson() ? $request->json() : $request->request;
            $bag->replace($this->sanitize($bag->all()));
        }

        return $next($request);
    }

    /**
     * Bersihkan string dari HTML. Dipakai juga oleh unit test.
     */
    public static function clean(string $value): string
    {
        // Buang <script>/<style> beserta isinya, lalu semua tag HTML lain.
        $value = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $value) ?? $value;

        return strip_tags($value);
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::SKIP_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            } elseif (is_string($value)) {
                $data[$key] = self::clean($value);
            }
        }

        return $data;
    }

    /**
     * @param  array<string|int, mixed>  $data
     */
    private function hasOperatorKey(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && str_starts_with($key, '$')) {
                return true;
            }

            if (is_array($value) && $this->hasOperatorKey($value)) {
                return true;
            }
        }

        return false;
    }

    private function invalid(string $message): Response
    {
        return response()->json([
            'error' => [
                'code' => 'INVALID_INPUT',
                'message' => $message,
            ],
        ], Response::HTTP_BAD_REQUEST);
    }
}
