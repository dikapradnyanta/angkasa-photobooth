<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Preset;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Controller untuk manajemen preset (paket foto) — FR-002.
 *
 * Endpoint (semua di bawah middleware auth:sanctum + role.admin):
 *   GET    /api/admin/presets           — list semua preset (dengan pagination)
 *   POST   /api/admin/presets           — buat preset baru
 *   GET    /api/admin/presets/{id}      — detail preset
 *   PUT    /api/admin/presets/{id}      — update preset
 *   DELETE /api/admin/presets/{id}      — hapus preset (soft: set is_active=false)
 *   POST   /api/admin/presets/{id}/duplicate — duplikat preset
 */
class PresetController extends Controller
{
    /**
     * GET /api/admin/presets
     * List preset dengan pagination dan filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Preset::query()
            ->visibleForKiosk($request->user()->scopedKioskId())
            ->orderBy('sort_order')
            ->orderBy('created_at');

        // Filter: is_active
        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        }

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $presets = $query->paginate($perPage);

        return response()->json([
            'data' => $presets->items(),
            'meta' => [
                'current_page' => $presets->currentPage(),
                'per_page' => $presets->perPage(),
                'total' => $presets->total(),
                'last_page' => $presets->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/admin/presets
     * Buat preset baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('presets', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
            'price_idr' => ['required', 'integer', 'min:0', 'max:99999999'],
            'duration_sec' => ['required', 'integer', 'min:30', 'max:3600'],
            'photo_count' => ['required', 'integer', 'min:1', 'max:20'],
            'layout' => ['nullable', 'array'],
            'allowed_filters' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        // Auto-generate slug jika tidak diberikan
        if (empty($validated['slug'])) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name']);
        }

        $validated['layout'] = $this->sanitizeFrameIds(
            $validated['layout'] ?? [],
            (int) $validated['photo_count']
        );

        // Preset dibuat untuk booth operator ini; superadmin (tanpa kiosk)
        // membuat preset katalog bersama (kiosk_id null).
        $validated['kiosk_id'] = $request->user()->scopedKioskId();

        $preset = Preset::create($validated);

        AuditLogger::record($request, 'preset.create', 'Preset', (string) $preset->_id, [], $this->auditSnapshot($preset));

        return response()->json(['data' => $preset], 201);
    }

    /**
     * GET /api/admin/presets/{id}
     * Detail preset berdasarkan ID.
     */
    public function show(string $id): JsonResponse
    {
        $preset = Preset::find($id);

        if (! $preset) {
            return $this->notFound();
        }

        return response()->json(['data' => $preset]);
    }

    /**
     * PUT /api/admin/presets/{id}
     * Update preset.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $preset = Preset::find($id);

        if (! $preset) {
            return $this->notFound();
        }

        if ($forbidden = $this->guardOwnership($request, $preset)) {
            return $forbidden;
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'slug' => ['sometimes', 'string', 'max:120', Rule::unique('presets', 'slug')->ignore($preset->_id, '_id')],
            'description' => ['nullable', 'string', 'max:500'],
            'price_idr' => ['sometimes', 'integer', 'min:0', 'max:99999999'],
            'duration_sec' => ['sometimes', 'integer', 'min:30', 'max:3600'],
            'photo_count' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'layout' => ['nullable', 'array'],
            'allowed_filters' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (array_key_exists('layout', $validated) || array_key_exists('photo_count', $validated)) {
            $validated['layout'] = $this->sanitizeFrameIds(
                $validated['layout'] ?? ($preset->layout ?? []),
                (int) ($validated['photo_count'] ?? $preset->photo_count)
            );
        }

        $before = $this->auditSnapshot($preset);

        $preset->update($validated);

        $fresh = $preset->fresh();
        $after = $this->auditSnapshot($fresh);

        AuditLogger::record($request, 'preset.update', 'Preset', (string) $preset->_id, $before, $after);

        // Perubahan harga dicatat terpisah agar mudah difilter/ditelusuri.
        if (($before['price_idr'] ?? null) !== ($after['price_idr'] ?? null)) {
            AuditLogger::record(
                $request,
                'preset.price_change',
                'Preset',
                (string) $preset->_id,
                ['price_idr' => $before['price_idr'] ?? null],
                ['price_idr' => $after['price_idr'] ?? null],
            );
        }

        return response()->json(['data' => $fresh]);
    }

    /**
     * DELETE /api/admin/presets/{id}
     * Hapus preset (hard delete — MongoDB tidak butuh soft delete).
     * Jika preset sedang dipakai sesi aktif, tolak dengan 409.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $preset = Preset::find($id);

        if (! $preset) {
            return $this->notFound();
        }

        if ($forbidden = $this->guardOwnership($request, $preset)) {
            return $forbidden;
        }

        $snapshot = $this->auditSnapshot($preset);

        $preset->delete();

        AuditLogger::record($request, 'preset.delete', 'Preset', $id, $snapshot, []);

        return response()->json(null, 204);
    }

    /**
     * POST /api/admin/presets/{id}/duplicate
     * Duplikat preset — salin semua field, buat slug baru, is_active=false.
     */
    public function duplicate(Request $request, string $id): JsonResponse
    {
        $original = Preset::find($id);

        if (! $original) {
            return $this->notFound();
        }

        // Salin semua atribut
        $copy = $original->replicate();

        // Modifikasi field untuk copy
        $copy->name = $original->name.' (Copy)';
        $copy->slug = $this->generateUniqueSlug($original->name.' Copy');
        $copy->is_active = false;   // draft dulu
        $copy->sort_order = $original->sort_order + 1;
        // Salinan menjadi milik booth pemohon (preset katalog bersama → preset booth).
        $copy->kiosk_id = $request->user()->scopedKioskId();

        // Unset _id agar MongoDB assign ID baru
        unset($copy->_id);
        $copy->save();

        AuditLogger::record(
            $request,
            'preset.duplicate',
            'Preset',
            (string) $copy->_id,
            [],
            $this->auditSnapshot($copy) + ['duplicated_from' => (string) $original->_id],
        );

        return response()->json(['data' => $copy], 201);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Snapshot field preset yang relevan untuk audit log.
     *
     * @return array<string, mixed>
     */
    private function auditSnapshot(Preset $preset): array
    {
        return $preset->only([
            'name',
            'slug',
            'description',
            'price_idr',
            'duration_sec',
            'photo_count',
            'layout',
            'allowed_filters',
            'is_active',
            'sort_order',
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'PRESET_NOT_FOUND',
                'message' => 'Preset tidak ditemukan.',
            ],
        ], 404);
    }

    /**
     * Preset milik booth lain tidak boleh diubah operator.
     * Preset katalog bersama (kiosk_id null) tetap boleh disunting siapa saja.
     */
    private function guardOwnership(Request $request, Preset $preset): ?JsonResponse
    {
        $owner = $preset->kiosk_id;

        if ($owner === null || $owner === '') {
            return null;
        }

        if ($request->user()->canAccessKiosk((string) $owner)) {
            return null;
        }

        return response()->json([
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'Preset ini milik booth lain.',
            ],
        ], 403);
    }

    /**
     * @param  array<string, mixed>  $layout
     * @return array<string, mixed>
     */
    private function sanitizeFrameIds(array $layout, int $photoCount): array
    {
        if (! isset($layout['active_frame_ids']) || ! is_array($layout['active_frame_ids'])) {
            return $layout;
        }

        $frameIds = array_values(array_unique(array_map('strval', $layout['active_frame_ids'])));
        $frames = Asset::query()
            ->whereIn('_id', $frameIds)
            ->where('type', 'FRAME')
            ->get()
            ->keyBy(fn (Asset $asset): string => (string) $asset->_id);

        $layout['active_frame_ids'] = array_values(array_filter(
            $frameIds,
            function (string $frameId) use ($frames, $photoCount): bool {
                $frame = $frames->get($frameId);
                $framePhotoCount = $frame?->framePhotoCount();

                return $frame !== null && ($framePhotoCount === null || $framePhotoCount === $photoCount);
            }
        ));

        return $layout;
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Preset::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
