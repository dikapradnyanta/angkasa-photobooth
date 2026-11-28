<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Middleware Idempotency-Key — AB-10.
 *
 * Memastikan mutasi kritis (POST/PATCH/PUT) bersifat idempoten:
 * jika client mengirim request dengan Idempotency-Key yang sama lebih dari sekali,
 * server mengembalikan response yang sama tanpa memproses ulang.
 *
 * Cara kerja:
 *   1. Baca header `Idempotency-Key` (UUID/string maks 128 char)
 *   2. Jika key sudah ada di cache → kembalikan response tersimpan (200/201/4xx)
 *   3. Jika belum → proses request, simpan response ke cache, kembalikan ke client
 *
 * Cache TTL: 24 jam (cukup untuk re-try window yang wajar)
 * Cache driver: default dari config/cache.php (biasanya redis/file)
 *
 * Endpoint yang menggunakan middleware ini (via route):
 *   - POST /api/admin/payments/charge  (menghindari double charge)
 *   - POST /api/admin/presets          (menghindari duplikat preset)
 *   - POST /api/admin/sessions         (menghindari duplikat sesi)
 *   - POST /api/admin/invoices/{id}/mark-paid (menghindari double mark)
 *
 * Referensi: https://stripe.com/docs/api/idempotent_requests
 */
class EnsureIdempotency
{
    /** Durasi simpan response idempoten di cache (detik) */
    const TTL_SECONDS = 86400; // 24 jam

    /** Panjang maksimum Idempotency-Key */
    const MAX_KEY_LENGTH = 128;

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        // Jika tidak ada header → lanjutkan tanpa cek idempotensi
        // (key bersifat opsional, kecuali jika route memaksa)
        if (! $idempotencyKey) {
            return $next($request);
        }

        // Validasi panjang key
        if (strlen($idempotencyKey) > self::MAX_KEY_LENGTH) {
            return response()->json([
                'error' => [
                    'code' => 'IDEMPOTENCY_KEY_TOO_LONG',
                    'message' => 'Idempotency-Key terlalu panjang (maksimal '.self::MAX_KEY_LENGTH.' karakter).',
                ],
            ], 422);
        }

        // Cache key: namespace per method + path + identitas + body + idempotency key
        // Namespace mencegah key tabrakan antar endpoint, client, dan payload berbeda
        $cacheKey = $this->buildCacheKey($request, $idempotencyKey);

        try {
            return Cache::lock($cacheKey.':lock', 60)->block(5, function () use ($next, $request, $cacheKey) {
                $cached = Cache::get($cacheKey);

                if ($cached !== null) {
                    return response()->json(
                        $cached['body'],
                        $cached['status'],
                        ['X-Idempotent-Replayed' => 'true'],
                    );
                }

                /** @var JsonResponse $response */
                $response = $next($request);

                $statusCode = $response->getStatusCode();
                if ($statusCode < 500) {
                    $body = json_decode($response->getContent(), true) ?? [];

                    Cache::put($cacheKey, [
                        'status' => $statusCode,
                        'body' => $body,
                    ], self::TTL_SECONDS);
                }

                return $response;
            });
        } catch (LockTimeoutException) {
            return response()->json([
                'error' => [
                    'code' => 'IDEMPOTENCY_IN_PROGRESS',
                    'message' => 'Permintaan dengan kunci idempotensi ini sedang diproses.',
                ],
            ], 409);
        }
    }

    /**
     * Buat cache key yang unik per endpoint + idempotency key.
     * Format: idempotency:{METHOD}:{path_hash}:{key}
     */
    private function buildCacheKey(Request $request, string $idempotencyKey): string
    {
        $method = $request->method();
        $pathHash = md5($request->path());
        $clientSession = $request->attributes->get('client_session');
        $identity = $request->user()?->getAuthIdentifier()
            ?? $clientSession?->_id
            ?? $request->ip();
        $identityHash = md5((string) $identity);
        $bodyHash = md5(serialize($this->canonicalize($request->all())));

        return "idempotency:{$method}:{$pathHash}:{$identityHash}:{$bodyHash}:{$idempotencyKey}";
    }

    /**
     * Urutan kunci JSON tidak boleh mengubah cache key.
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function canonicalize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonicalize($value);
            }
        }

        ksort($data);

        return $data;
    }
}
