<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AuditLogger — AB-27.
 *
 * Mencatat siapa mengubah preset, harga, aset, dan setting beserta diff
 * sebelum/sesudah ke koleksi `audit_logs` (append-only, lihat {@see AuditLog}).
 *
 * Aturan keamanan:
 *  - Hanya field yang berubah yang disimpan (diff), bukan seluruh dokumen.
 *  - Field/key sensitif (password, secret, token, key, signature, payload)
 *    tidak pernah disimpan apa adanya — diganti marker `[REDACTED:<hmac8>]`
 *    sehingga perubahan tetap terdeteksi tanpa membocorkan nilai.
 *  - Payload pembayaran mentah (mis. midtrans_payload) tidak pernah dicatat.
 *  - Kegagalan menulis audit dicatat ke log aplikasi (tanpa data diff) dan
 *    tidak menggagalkan request admin.
 */
class AuditLogger
{
    /** Pola nama field/key yang nilainya tidak boleh tersimpan. */
    private const SENSITIVE_PATTERN = '/(password|secret|token|key|signature|payload|credential)/i';

    /**
     * @param  array<string, mixed>  $before  Nilai sebelum perubahan ([] untuk create)
     * @param  array<string, mixed>  $after  Nilai sesudah perubahan ([] untuk delete)
     */
    public static function record(
        Request $request,
        string $action,
        string $resourceType,
        ?string $resourceId,
        array $before = [],
        array $after = [],
    ): ?AuditLog {
        $admin = $request->user();

        if (! $admin instanceof AdminUser) {
            return null;
        }

        $changes = self::diff($before, $after);

        // Update tanpa perubahan nyata tidak perlu dicatat.
        if ($changes['before'] === [] && $changes['after'] === [] && $before !== [] && $after !== []) {
            return null;
        }

        try {
            return AuditLog::record(
                $admin,
                $action,
                $resourceType,
                $resourceId,
                $changes,
                [
                    'ip' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                ]
            );
        } catch (Throwable $e) {
            Log::error('[audit] gagal menulis audit log', [
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Hitung diff before/after: hanya key yang berbeda, nilai sensitif di-redact.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{before: array<string, mixed>, after: array<string, mixed>}
     */
    public static function diff(array $before, array $after): array
    {
        $outBefore = [];
        $outAfter = [];

        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;

            if (json_encode($old) === json_encode($new)) {
                continue;
            }

            if (array_key_exists($key, $before)) {
                $outBefore[$key] = self::mask((string) $key, $old);
            }
            if (array_key_exists($key, $after)) {
                $outAfter[$key] = self::mask((string) $key, $new);
            }
        }

        return ['before' => $outBefore, 'after' => $outAfter];
    }

    /**
     * Redact nilai bila nama field sensitif. Marker memuat HMAC pendek agar
     * perubahan nilai tetap terlihat (marker berbeda) tanpa membuka nilainya.
     */
    public static function mask(string $field, mixed $value): mixed
    {
        if (! preg_match(self::SENSITIVE_PATTERN, $field)) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        return '[REDACTED:'.substr(hash_hmac('sha256', (string) json_encode($value), (string) config('app.key')), 0, 8).']';
    }

    /**
     * Untuk setting: field `value` bersifat sensitif bila KEY setting-nya sensitif.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function maskSettingValue(string $settingKey, array $attributes): array
    {
        if (array_key_exists('value', $attributes) && preg_match(self::SENSITIVE_PATTERN, $settingKey)) {
            $attributes['value'] = self::mask('secret', $attributes['value']);
        }

        return $attributes;
    }
}
