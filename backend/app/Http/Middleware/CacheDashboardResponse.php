<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CacheDashboardResponse
{
    private const TTL_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $cacheKey = $this->buildCacheKey($request);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            $response = response()->json($cached['body'], $cached['status']);
            $response->headers->set('X-Dashboard-Cache', 'HIT');
        } else {
            $response = $next($request);

            if (! $this->isCacheable($response)) {
                return $response;
            }

            $body = json_decode($response->getContent() ?: '[]', true);

            if (! is_array($body)) {
                return $response;
            }

            Cache::put($cacheKey, [
                'status' => $response->getStatusCode(),
                'body' => $body,
            ], self::TTL_SECONDS);

            $response->headers->set('X-Dashboard-Cache', 'MISS');
        }

        $body = json_decode($response->getContent() ?: '[]', true);
        $payload = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $response->setEtag(hash('sha256', $payload === false ? '' : $payload));
        $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
        $response->headers->set('Vary', 'Authorization');

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }

    private function isCacheable(Response $response): bool
    {
        return $response instanceof JsonResponse
            && $response->getStatusCode() === Response::HTTP_OK;
    }

    private function buildCacheKey(Request $request): string
    {
        $user = $request->user();
        $identity = $user === null
            ? 'guest'
            : get_class($user).':'.$user->getAuthIdentifier();

        // Kiosk scope bisa berubah (reassign) tanpa mengubah identity user.
        $kioskScope = $user instanceof AdminUser ? $user->scopedKioskId() : null;
        $identity .= ':'.($kioskScope ?? 'global');

        $query = [];
        foreach ($request->query() as $key => $value) {
            $query[$key] = $this->normalizeQueryValue($value);
        }
        ksort($query);

        $queryHash = md5(json_encode($query, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '');
        $bucket = intdiv(now()->getTimestamp(), self::TTL_SECONDS);

        return 'dashboard:response:'.$bucket.':'.md5($request->path()).':'.$queryHash.':'.md5($identity);
    }

    private function normalizeQueryValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalizeQueryValue($item);
            }
            ksort($normalized);

            return $normalized;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return $value;
    }
}
