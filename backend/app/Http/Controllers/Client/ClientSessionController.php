<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Preset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientSessionController extends Controller
{
    /**
     * GET /api/client/session — info sesi milik client (dari share_token).
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->attributes->get('client_session')]);
    }

    /**
     * PATCH /api/client/session/photos — simpan foto hasil kamera booth ke sesi.
     */
    public function savePhotos(Request $request): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');

        if ($session->decoration_locked) {
            return response()->json([
                'error' => [
                    'code' => 'DECORATION_LOCKED',
                    'message' => 'Dekorasi sudah dikunci. Minta admin untuk membuka kembali.',
                ],
            ], 423);
        }

        $maxPhotos = (int) ($session->preset_snapshot['photo_count'] ?? 0);

        if ($maxPhotos < 1) {
            $preset = Preset::find($session->preset_id);
            $maxPhotos = (int) ($preset?->photo_count ?? 20);
        }

        $photos = collect($request->input('photos', []))
            ->map(fn ($photo, int $index) => is_string($photo) && str_starts_with($photo, 'data:image/')
                ? [
                    'cloudinary_id' => sprintf('local-%s-%d', (string) $session->_id, $index + 1),
                    'url' => $photo,
                    'thumbnail_url' => $photo,
                ]
                : $photo)
            ->values()
            ->all();

        $request->merge(['photos' => $photos]);

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
            'photos.*.cloudinary_id' => ['required', 'string', 'max:255'],
            'photos.*.url' => ['required', 'string', 'regex:/^(https?:\/\/|data:image\/)/i'],
            'photos.*.thumbnail_url' => ['sometimes', 'nullable', 'string', 'regex:/^(https?:\/\/|data:image\/)/i'],
            'preset' => ['sometimes', 'nullable', 'string'],
            'themeId' => ['sometimes', 'nullable', 'string'],
            'frameColor' => ['sometimes', 'nullable', 'string'],
        ]);

        $cloudinaryIds = collect($validated['photos'])->pluck('cloudinary_id');

        if ($cloudinaryIds->count() !== $cloudinaryIds->unique()->count()) {
            return response()->json([
                'error' => [
                    'code' => 'DUPLICATE_PHOTO',
                    'message' => 'Cloudinary ID foto tidak boleh duplikat dalam satu sesi.',
                ],
            ], 422);
        }

        $meta = [
            'preset' => $validated['preset'] ?? null,
            'themeId' => $validated['themeId'] ?? null,
            'frameColor' => $validated['frameColor'] ?? null,
        ];

        $session->photos = $validated['photos'];
        $session->decoration_data = array_filter($meta, fn ($value) => $value !== null) + ($session->decoration_data ?? []);
        $session->advanceTo('CAPTURING');
        $session->save();

        return response()->json([
            'data' => [
                'id' => (string) $session->_id,
                'photos' => $session->photos,
                'decoration_data' => $session->decoration_data,
            ],
            'message' => 'Foto berhasil disimpan ke sesi.',
        ]);
    }
}
