<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AlertService — AB-31.
 *
 * Mengirim alert operasional (booth offline, webhook pembayaran bermasalah, dll).
 *  - Selalu ditulis ke log dengan context (termasuk request_id bila ada).
 *  - Opsional dikirim ke webhook (config alerts.webhook_url).
 *  - Dedupe: event+key yang sama tidak diulang dalam alerts.dedupe_minutes.
 *  - Tidak pernah melempar exception — kegagalan alert tidak boleh menjatuhkan request.
 *  - Context disaring: nilai pada key sensitif tidak pernah ikut terkirim.
 */
class AlertService
{
    private const SENSITIVE = '/(password|secret|token|key|signature|payload|credential)/i';

    /**
     * @param  'warning'|'error'|'critical'  $level
     * @param  array<string, scalar|null>  $context
     * @return bool true jika alert diproses (tidak ter-dedupe)
     */
    public static function notify(string $level, string $event, string $message, array $context = [], ?string $dedupeKey = null): bool
    {
        try {
            $ttl = max(1, (int) config('alerts.dedupe_minutes', 30));

            if ($dedupeKey !== null && ! Cache::add('alert:'.$event.':'.sha1($dedupeKey), 1, now()->addMinutes($ttl))) {
                return false;
            }

            $context = self::sanitize($context) + ['alert_event' => $event];

            Log::log($level, "[alert] {$event}: {$message}", $context);

            $url = config('alerts.webhook_url');

            if (is_string($url) && $url !== '') {
                Http::timeout(3)->post($url, [
                    'text' => sprintf(
                        '[%s] %s — %s (%s)',
                        strtoupper($level),
                        $event,
                        $message,
                        config('app.env')
                    ),
                    'event' => $event,
                    'level' => $level,
                    'context' => $context,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            Log::error('[alert] gagal mengirim alert', ['alert_event' => $event, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function sanitize(array $context): array
    {
        $clean = [];

        foreach ($context as $key => $value) {
            if (preg_match(self::SENSITIVE, (string) $key)) {
                continue;
            }

            $clean[$key] = is_scalar($value) || $value === null ? $value : '[complex]';
        }

        return $clean;
    }
}
