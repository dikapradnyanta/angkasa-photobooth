<?php

namespace App\Http\Controllers\Client;

use App\Contracts\StorageInterface;
use App\Http\Controllers\Controller;
use App\Models\Preset;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ClientSessionController extends Controller
{
    public function __construct(private readonly StorageInterface $storage) {}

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

        $request->validate([
            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
        ]);

        try {
            $photos = $this->uploadDataUrlPhotos($request->input('photos', []), $session);
        } catch (Throwable $e) {
            Log::error('Gagal upload foto sesi ke Cloudinary', [
                'session_id' => (string) $session->_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => [
                    'code' => 'PHOTO_UPLOAD_FAILED',
                    'message' => 'Gagal mengunggah foto ke penyimpanan. Coba lagi.',
                ],
            ], 502);
        }

        $request->merge(['photos' => $photos]);

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
            'photos.*.cloudinary_id' => ['required', 'string', 'max:255'],
            'photos.*.url' => ['required', 'string', 'regex:/^https?:\/\//i'],
            'photos.*.thumbnail_url' => ['sometimes', 'nullable', 'string', 'regex:/^https?:\/\//i'],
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

    /**
     * Upload semua foto data URL hasil kamera booth ke Cloudinary; MongoDB hanya menyimpan URL.
     *
     * @param  array<int, mixed>  $photos
     * @return array<int, mixed>
     */
    private function uploadDataUrlPhotos(array $photos, Session $session): array
    {
        $items = array_values($photos);
        $prepared = [];
        $tempPaths = [];

        try {
            foreach ($items as $index => $photo) {
                if (! is_string($photo) || ! str_starts_with($photo, 'data:image/')) {
                    continue;
                }

                if (! preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#is', $photo, $matches)) {
                    throw new InvalidArgumentException('Format data URL foto tidak valid.');
                }

                $binary = base64_decode($matches[2], true);

                if ($binary === false) {
                    throw new InvalidArgumentException('Isi base64 foto tidak valid.');
                }

                $mime = strtolower($matches[1]);
                $extension = match ($mime) {
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                    default => 'jpg',
                };
                $tmpPath = tempnam(sys_get_temp_dir(), 'angkasa-photo-');

                if ($tmpPath === false) {
                    throw new RuntimeException('Gagal membuat berkas sementara foto.');
                }

                $tempPaths[] = $tmpPath;
                file_put_contents($tmpPath, $binary);

                $prepared[$index] = new UploadedFile(
                    $tmpPath,
                    sprintf('pose-%d-%s.%s', $index + 1, (string) $session->_id, $extension),
                    $mime,
                    null,
                    true,
                );
            }

            if ($prepared === []) {
                return $items;
            }

            $options = ['folder' => 'angkasabooth/sessions/'.$session->_id];

            $uploads = count($prepared) === 1
                ? [array_key_first($prepared) => $this->storage->upload($prepared[array_key_first($prepared)], $options)]
                : $this->storage->uploadMany($prepared, $options);

            $uploadedIds = [];

            try {
                foreach ($prepared as $index => $_) {
                    $upload = $uploads[$index] ?? null;

                    if (! is_array($upload)) {
                        throw new RuntimeException('Respons upload Cloudinary tidak lengkap.');
                    }

                    $url = $upload['secure_url'] ?? $upload['url'] ?? null;
                    $publicId = $upload['public_id'] ?? null;

                    if (! $publicId || ! $url) {
                        throw new RuntimeException('Respons upload Cloudinary tidak lengkap.');
                    }

                    $uploadedIds[] = $publicId;
                    $items[$index] = [
                        'cloudinary_id' => $publicId,
                        'url' => $url,
                        'thumbnail_url' => $upload['thumbnail_url'] ?? $url,
                    ];
                }
            } catch (Throwable $e) {
                foreach ($uploadedIds as $publicId) {
                    try {
                        $this->storage->delete($publicId, ['invalidate' => true]);
                    } catch (Throwable) {
                        // Biarkan foto yatim dihapus retensi manual; error utama tetap dilaporkan.
                    }
                }

                throw $e;
            }

            return $items;
        } finally {
            foreach ($tempPaths as $path) {
                @unlink($path);
            }
        }
    }
}
