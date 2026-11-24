<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\StorageInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAssetRequest;
use App\Http\Requests\Admin\UpdateAssetRequest;
use App\Models\Asset;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function __construct(private readonly StorageInterface $storage) {}

    /**
     * GET /api/admin/assets
     */
    public function index(Request $request): JsonResponse
    {
        $query = Asset::query()
            ->where('admin_user_id', (string) $request->user()->_id)
            ->orderBy('sort_order')
            ->orderByDesc('created_at');

        if ($request->filled('type')) {
            $query->where('type', strtoupper((string) $request->query('type')));
        }

        if ($request->has('active')) {
            $active = filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($active !== null) {
                $query->where('is_active', $active);
            }
        }

        if ($request->filled('tag')) {
            $query->where('tags', (string) $request->query('tag'));
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->query('search').'%');
        }

        $perPage = min((int) $request->query('per_page', 15), 100);
        $assets = $query->paginate($perPage);

        return response()->json([
            'data' => $assets->items(),
            'meta' => [
                'current_page' => $assets->currentPage(),
                'per_page' => $assets->perPage(),
                'total' => $assets->total(),
                'last_page' => $assets->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/admin/assets
     */
    public function store(StoreAssetRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $file = $request->file('file');

        $folder = $validated['folder'] ?? 'angkasabooth/assets/'.strtolower($validated['type']);
        $upload = $this->storage->upload($file, ['folder' => $folder]);

        $thumbnailUrl = $upload['thumbnail_url'] ?? $upload['secure_url'] ?? $upload['url'] ?? null;
        if ($request->hasFile('thumbnail')) {
            $thumbUpload = $this->storage->upload($request->file('thumbnail'), ['folder' => $folder.'/thumbnails']);
            $thumbnailUrl = $thumbUpload['secure_url'] ?? $thumbUpload['url'] ?? $thumbnailUrl;
        }

        $meta = $validated['meta'] ?? [];
        $meta = array_filter(array_merge($meta, [
            'width' => $upload['width'] ?? null,
            'height' => $upload['height'] ?? null,
            'format' => $upload['format'] ?? ($file?->getClientOriginalExtension()),
            'size_bytes' => $upload['bytes'] ?? ($file?->getSize()),
            'resource_type' => $upload['resource_type'] ?? 'image',
            'original_name' => $file?->getClientOriginalName(),
            'mime_type' => $file?->getMimeType(),
        ]), fn ($value) => $value !== null);

        if (array_key_exists('bounding_box', $validated)) {
            $meta['bounding_box'] = $validated['bounding_box'];
        }

        $asset = Asset::create([
            'name' => $validated['name'],
            'admin_user_id' => (string) $request->user()->_id,
            'type' => strtoupper($validated['type']),
            'cloudinary_id' => $upload['public_id'],
            'url' => $upload['url'] ?? $upload['secure_url'],
            'thumbnail_url' => $thumbnailUrl,
            'tags' => $validated['tags'] ?? [],
            'meta' => $meta,
            'layout' => strtoupper($validated['type']) === 'FRAME' ? ($validated['layout'] ?? 'single') : 'single',
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        AuditLogger::record($request, 'asset.create', 'Asset', (string) $asset->_id, [], $this->auditSnapshot($asset));

        return response()->json(['data' => $asset], 201);
    }

    /**
     * GET /api/admin/assets/{id}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $asset = Asset::where('admin_user_id', (string) $request->user()->_id)->find($id);

        if (! $asset) {
            return $this->notFound();
        }

        return response()->json(['data' => $asset]);
    }

    /**
     * PUT/PATCH /api/admin/assets/{id}
     */
    public function update(UpdateAssetRequest $request, string $id): JsonResponse
    {
        $asset = Asset::where('admin_user_id', (string) $request->user()->_id)->find($id);

        if (! $asset) {
            return $this->notFound();
        }

        $validated = $request->validated();
        $updates = collect($validated)->except(['file', 'thumbnail', 'bounding_box', 'folder'])->toArray();

        if (isset($updates['type'])) {
            $updates['type'] = strtoupper($updates['type']);
        }

        $meta = $asset->meta ?? [];
        if (array_key_exists('meta', $validated) && is_array($validated['meta'])) {
            $meta = array_merge($meta, $validated['meta']);
        }
        if (array_key_exists('bounding_box', $validated)) {
            $meta['bounding_box'] = $validated['bounding_box'];
        }

        $folder = 'angkasabooth/assets/'.strtolower($updates['type'] ?? $asset->type);

        if ($request->hasFile('file')) {
            $oldPublicId = $asset->cloudinary_id;
            $upload = $this->storage->upload($request->file('file'), ['folder' => $folder]);

            $updates['cloudinary_id'] = $upload['public_id'];
            $updates['url'] = $upload['url'] ?? $upload['secure_url'];
            $updates['thumbnail_url'] = $upload['thumbnail_url'] ?? $upload['secure_url'] ?? $upload['url'] ?? $asset->thumbnail_url;
            $meta = array_filter(array_merge($meta, [
                'width' => $upload['width'] ?? null,
                'height' => $upload['height'] ?? null,
                'format' => $upload['format'] ?? null,
                'size_bytes' => $upload['bytes'] ?? null,
                'resource_type' => $upload['resource_type'] ?? null,
                'original_name' => $request->file('file')?->getClientOriginalName(),
                'mime_type' => $request->file('file')?->getMimeType(),
            ]), fn ($value) => $value !== null);

            if ($oldPublicId && $oldPublicId !== $upload['public_id']) {
                $this->storage->delete($oldPublicId, ['resource_type' => $meta['resource_type'] ?? 'image']);
            }
        }

        if ($request->hasFile('thumbnail')) {
            $thumbUpload = $this->storage->upload($request->file('thumbnail'), ['folder' => $folder.'/thumbnails']);
            $updates['thumbnail_url'] = $thumbUpload['secure_url'] ?? $thumbUpload['url'] ?? ($updates['thumbnail_url'] ?? $asset->thumbnail_url);
        }

        $updates['meta'] = $meta;
        $before = $this->auditSnapshot($asset);
        $asset->update($updates);

        $fresh = $asset->fresh();
        AuditLogger::record($request, 'asset.update', 'Asset', (string) $asset->_id, $before, $this->auditSnapshot($fresh));

        return response()->json(['data' => $fresh]);
    }

    /**
     * DELETE /api/admin/assets/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $asset = Asset::where('admin_user_id', (string) $request->user()->_id)->find($id);

        if (! $asset) {
            return $this->notFound();
        }

        $snapshot = $this->auditSnapshot($asset);

        $resourceType = $asset->meta['resource_type'] ?? 'image';
        $this->storage->delete($asset->cloudinary_id, ['resource_type' => $resourceType]);
        $asset->delete();

        AuditLogger::record($request, 'asset.delete', 'Asset', $id, $snapshot, []);

        return response()->json(null, 204);
    }

    /**
     * Snapshot field aset untuk audit log.
     *
     * @return array<string, mixed>
     */
    private function auditSnapshot(Asset $asset): array
    {
        return $asset->only(['name', 'type', 'cloudinary_id', 'url', 'thumbnail_url', 'tags', 'is_active', 'sort_order']);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'ASSET_NOT_FOUND',
                'message' => 'Asset tidak ditemukan.',
            ],
        ], 404);
    }
}
