<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller untuk manajemen pengaturan sistem — AB-21.
 *
 * Settings adalah key-value store untuk konfigurasi admin.
 * Setiap key bersifat unik (upsert, bukan insert baru).
 *
 * Contoh keys:
 *   - dashboard.daily_session_target  (INT)   — target sesi harian untuk indikator dashboard
 *   - system.maintenance_mode         (BOOL)  — mode maintenance kiosk
 *   - payment.midtrans_env            (STRING) — 'sandbox' | 'production'
 *   - session.default_duration        (INT)   — durasi default sesi (detik)
 *
 * Endpoints (semua di bawah middleware auth:sanctum + role.admin):
 *   GET    /api/admin/settings           — list semua settings
 *   GET    /api/admin/settings/{key}     — detail setting by key
 *   PUT    /api/admin/settings/{key}     — upsert setting by key
 *   DELETE /api/admin/settings/{key}     — hapus setting by key
 */
class SettingController extends Controller
{
    // =========================================================================
    // LIST
    // =========================================================================

    /**
     * GET /api/admin/settings
     * Daftar semua setting — mendukung filter is_public.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Setting::query()->orderBy('key', 'asc');

        // Filter opsional: is_public
        if ($request->filled('is_public')) {
            $query->where('is_public', filter_var($request->input('is_public'), FILTER_VALIDATE_BOOLEAN));
        }

        $settings = $query->get();

        return response()->json([
            'data' => $settings->map(fn (Setting $s) => $this->formatSetting($s))->values(),
        ]);
    }

    // =========================================================================
    // DETAIL
    // =========================================================================

    /**
     * GET /api/admin/settings/{key}
     * Detail satu setting berdasarkan key (dot-notation).
     * Key di-encode dari URL: titik menjadi titik biasa (tidak perlu encoding khusus).
     */
    public function show(string $key): JsonResponse
    {
        $setting = Setting::where('key', $key)->first();

        if (! $setting) {
            return response()->json([
                'error' => [
                    'code' => 'SETTING_NOT_FOUND',
                    'message' => "Setting dengan key '{$key}' tidak ditemukan.",
                ],
            ], 404);
        }

        return response()->json([
            'data' => $this->formatSetting($setting),
        ]);
    }

    // =========================================================================
    // UPSERT (PUT)
    // =========================================================================

    /**
     * PUT /api/admin/settings/{key}
     * Buat atau update setting untuk key tertentu (upsert).
     *
     * Body (JSON):
     *   value       : mixed   — nilai baru (required)
     *   type        : string  — STRING|INT|BOOL|JSON (opsional, default: STRING)
     *   description : string  — keterangan (opsional)
     *   is_public   : bool    — dapat diakses tanpa auth (opsional, default: false)
     */
    public function upsert(Request $request, string $key): JsonResponse
    {
        // Validasi key: hanya huruf, angka, titik, underscore, strip
        if (! preg_match('/^[a-zA-Z0-9._\-]+$/', $key)) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_KEY',
                    'message' => 'Key hanya boleh mengandung huruf, angka, titik, underscore, dan strip.',
                ],
            ], 422);
        }

        $validated = $request->validate([
            'value' => ['required'],
            'type' => ['nullable', 'string', 'in:'.implode(',', Setting::TYPES)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $type = strtoupper($validated['type'] ?? 'STRING');
        $value = $validated['value'];

        // Cast value sesuai type untuk konsistensi penyimpanan
        $value = match ($type) {
            'INT' => (int) $value,
            'BOOL' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'JSON' => is_array($value) ? $value : json_decode($value, true),
            default => (string) $value,
        };

        $updateData = [
            'value' => $value,
            'type' => $type,
        ];

        if (array_key_exists('description', $validated)) {
            $updateData['description'] = $validated['description'];
        }
        if (array_key_exists('is_public', $validated)) {
            $updateData['is_public'] = (bool) $validated['is_public'];
        }

        $existing = Setting::where('key', $key)->first();
        $before = $existing ? $this->auditSnapshot($existing) : [];

        $setting = Setting::updateOrCreate(
            ['key' => $key],
            $updateData
        );

        $isNew = $setting->wasRecentlyCreated;

        AuditLogger::record(
            $request,
            $isNew ? 'setting.create' : 'setting.update',
            'Setting',
            $key,
            AuditLogger::maskSettingValue($key, $before),
            AuditLogger::maskSettingValue($key, $this->auditSnapshot($setting)),
        );

        return response()->json([
            'data' => $this->formatSetting($setting),
            'message' => $isNew
                ? "Setting '{$key}' berhasil dibuat."
                : "Setting '{$key}' berhasil diperbarui.",
        ], $isNew ? 201 : 200);
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    /**
     * DELETE /api/admin/settings/{key}
     * Hapus setting berdasarkan key.
     */
    public function destroy(Request $request, string $key): JsonResponse
    {
        $setting = Setting::where('key', $key)->first();

        if (! $setting) {
            return response()->json([
                'error' => [
                    'code' => 'SETTING_NOT_FOUND',
                    'message' => "Setting dengan key '{$key}' tidak ditemukan.",
                ],
            ], 404);
        }

        $snapshot = AuditLogger::maskSettingValue($key, $this->auditSnapshot($setting));

        $setting->delete();

        AuditLogger::record($request, 'setting.delete', 'Setting', $key, $snapshot, []);

        return response()->json([
            'message' => "Setting '{$key}' berhasil dihapus.",
        ]);
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Snapshot field setting untuk audit log (nilai sensitif di-mask oleh AuditLogger).
     *
     * @return array<string, mixed>
     */
    private function auditSnapshot(Setting $setting): array
    {
        return $setting->only(['value', 'type', 'description', 'is_public']);
    }

    /**
     * Format Setting menjadi array response.
     * Nilai di-cast sesuai type agar tipe JSON tepat.
     */
    private function formatSetting(Setting $setting): array
    {
        $value = match ($setting->type) {
            'INT' => (int) $setting->value,
            'BOOL' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'JSON' => is_array($setting->value) ? $setting->value : json_decode($setting->value, true),
            default => (string) $setting->value,
        };

        return [
            'key' => $setting->key,
            'value' => $value,
            'type' => $setting->type,
            'description' => $setting->description,
            'is_public' => (bool) $setting->is_public,
            'updated_at' => $setting->updated_at?->toIso8601String(),
        ];
    }
}
