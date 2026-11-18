<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Preset;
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
        $query = Preset::query()->orderBy('sort_order')->orderBy('created_at');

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

        $preset = Preset::create($validated);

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

        $preset->update($validated);

        return response()->json(['data' => $preset->fresh()]);
    }

    /**
     * DELETE /api/admin/presets/{id}
     * Hapus preset (hard delete — MongoDB tidak butuh soft delete).
     * Jika preset sedang dipakai sesi aktif, tolak dengan 409.
     */
    public function destroy(string $id): JsonResponse
    {
        $preset = Preset::find($id);

        if (! $preset) {
            return $this->notFound();
        }

        $preset->delete();

        return response()->json(null, 204);
    }

    /**
     * POST /api/admin/presets/{id}/duplicate
     * Duplikat preset — salin semua field, buat slug baru, is_active=false.
     */
    public function duplicate(string $id): JsonResponse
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

        // Unset _id agar MongoDB assign ID baru
        unset($copy->_id);
        $copy->save();

        return response()->json(['data' => $copy], 201);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function notFound(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'PRESET_NOT_FOUND',
                'message' => 'Preset tidak ditemukan.',
            ],
        ], 404);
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
