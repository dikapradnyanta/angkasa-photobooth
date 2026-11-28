<?php

namespace App\Http\Controllers\Booth;

use App\Http\Controllers\Contract\DashboardController;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Counter;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Endpoint khusus layar booth.
 *
 * Semua route di sini memakai token hasil handoff yang sudah dibatasi
 * ability 'booth', sehingga tidak bisa memakai endpoint admin penuh.
 */
class BoothController extends Controller
{
    public function presets(Request $request): JsonResponse
    {
        $frames = Asset::query()
            ->where('admin_user_id', (string) $request->user()->_id)
            ->where('type', 'FRAME')
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Asset $asset): string => (string) $asset->_id);

        $stickers = Asset::query()
            ->where('admin_user_id', (string) $request->user()->_id)
            ->where('type', 'STICKER')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $data = Preset::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Preset $preset) use ($frames, $stickers): array {
                $frameIds = array_map('strval', (array) ($preset->layout['active_frame_ids'] ?? []));
                $photoCount = (int) ($preset->photo_count ?? 1);
                $frameOptions = [];

                foreach ($frameIds as $frameId) {
                    if (! isset($frames[$frameId]) || ! $this->frameMatchesPhotoCount($frames[$frameId], $photoCount)) {
                        continue;
                    }

                    $frame = $frames[$frameId];
                    $geometry = $frame->frameGeometry($photoCount);
                    $geometry['name'] = $frame->name;
                    $frameOptions[] = $geometry;
                }

                $firstFrame = $frameOptions[0] ?? null;
                $frameLayout = $firstFrame['layout'] ?? 'single';

                return [
                    'id' => (string) $preset->_id,
                    'code' => $preset->slug,
                    'name' => $preset->name,
                    'category' => $preset->layout['category'] ?? 'Photostrip',
                    'description' => $preset->description,
                    'active' => true,
                    'badge' => $preset->layout['badge'] ?? null,
                    'accent_color' => $preset->layout['accent_color'] ?? '#8E8AE0',
                    'layout_config' => $preset->layout ?? [],
                    'frame_layout' => $frameLayout,
                    'frame_name' => $firstFrame['name'] ?? null,
                    'frame_geometry' => $firstFrame,
                    'frames' => array_values($frameOptions),
                    'stickers' => Asset::resolveStickerAssets($stickers, $preset),
                    'pricing_config' => [
                        'session_price' => (int) $preset->price_idr,
                        'free_prints_included' => (int) ($preset->layout['free_prints_included'] ?? 0),
                    ],
                    'poses' => $photoCount,
                ];
            })->values()->all();

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function me(Request $request): JsonResponse
    {
        return app(DashboardController::class)->booth($request);
    }

    /**
     * POST /api/booth/heartbeat — tandai kiosk online dan perbarui last ping.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $kiosk = Kiosk::forAdmin($request->user());

        if (! $kiosk) {
            return response()->json([
                'error' => ['code' => 'KIOSK_NOT_FOUND', 'message' => 'Kiosk belum terdaftar.'],
            ], 404);
        }

        $kiosk->status = 'ONLINE';
        $kiosk->last_ping_at = now();
        $kiosk->save();

        return $this->me($request);
    }

    public function storeSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preset_id' => ['required', 'string'],
            'frame_id' => ['sometimes', 'nullable', 'string'],
        ]);

        $kiosk = Kiosk::forAdmin($request->user());

        if (! $kiosk) {
            return response()->json([
                'error' => ['code' => 'KIOSK_NOT_FOUND', 'message' => 'Kiosk belum terdaftar.'],
            ], 404);
        }

        $preset = Preset::find($validated['preset_id']);

        if (! $preset || ! $preset->is_active) {
            return response()->json([
                'error' => ['code' => 'PRESET_NOT_FOUND', 'message' => 'Preset tidak ditemukan atau tidak aktif.'],
            ], 404);
        }

        $selectedFrameId = $validated['frame_id'] ?? null;
        $frameIds = array_map('strval', (array) ($preset->layout['active_frame_ids'] ?? []));
        $compatibleFrameIds = $this->compatibleFrameIds($frameIds, (int) $preset->photo_count);

        if ($selectedFrameId && ! in_array((string) $selectedFrameId, $compatibleFrameIds, true)) {
            return response()->json([
                'error' => ['code' => 'FRAME_NOT_IN_PRESET', 'message' => 'Frame tidak tersedia untuk preset ini.'],
            ], 422);
        }

        $activeSession = Session::activeForKiosk((string) $kiosk->_id)->first();

        if ($activeSession) {
            return response()->json([
                'error' => [
                    'code' => 'KIOSK_BUSY',
                    'message' => 'Kiosk masih punya sesi aktif.',
                    'active_session_id' => (string) $activeSession->_id,
                ],
            ], 409);
        }

        $session = Session::create([
            'session_number' => Counter::nextVal('session_number'),
            'kiosk_id' => (string) $kiosk->_id,
            'preset_id' => (string) $preset->_id,
            'preset_snapshot' => Session::presetSnapshot($preset, (string) $request->user()->_id, $selectedFrameId),
            'share_token' => Str::random(32),
            'handoff_token' => Str::random(32),
            'handoff_expires_at' => now()->addMinutes(5),
            'booth_release_pending_at' => now(),
            'status' => 'PENDING',
            'amount_idr' => $preset->price_idr,
            'photos' => [],
            'decoration_data' => [],
        ]);

        $session->transitionTo('ACTIVE');
        $session->save();

        return response()->json([
            'data' => [
                'id' => (string) $session->_id,
                'session_number' => $session->session_number,
                'share_token' => $session->share_token,
                'handoff_token' => $session->handoff_token,
                'amount_idr' => (int) $session->amount_idr,
                'preset' => ['id' => (string) $preset->_id, 'name' => $preset->name],
                'editor_url' => '/editor?share_token='.$session->share_token,
                'handoff_url' => '/editor?handoff_token='.$session->handoff_token,
            ],
        ], 201);
    }

    /**
     * POST /api/booth/sessions/{session}/release
     * Validasi kasir + handoff sebelum bilik dibebaskan untuk antrean berikutnya.
     */
    public function releaseSession(Request $request, string $session): JsonResponse
    {
        $validated = $request->validate([
            'invoice_ref' => ['required', 'string', 'max:64'],
        ]);

        $kiosk = Kiosk::forAdmin($request->user());

        if (! $kiosk) {
            return response()->json([
                'error' => ['code' => 'KIOSK_NOT_FOUND', 'message' => 'Kiosk belum terdaftar.'],
            ], 404);
        }

        $boothSession = Session::query()
            ->where('_id', $session)
            ->where('kiosk_id', (string) $kiosk->_id)
            ->first();

        if (! $boothSession) {
            return response()->json([
                'error' => ['code' => 'SESSION_NOT_FOUND', 'message' => 'Sesi tidak ditemukan.'],
            ], 404);
        }

        if ($boothSession->booth_released_at) {
            return response()->json([
                'data' => [
                    'session_id' => (string) $boothSession->_id,
                    'booth_released_at' => $boothSession->booth_released_at?->toISOString(),
                ],
                'message' => 'Bilik sudah dilepas untuk sesi ini.',
            ]);
        }

        if (! $boothSession->handoff_used_at) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_REQUIRED',
                    'message' => 'QR sesi belum di-scan di HP pengunjung.',
                ],
            ], 422);
        }

        $payment = Payment::query()
            ->where('session_id', (string) $boothSession->_id)
            ->where('invoice_ref', $validated['invoice_ref'])
            ->where('status', 'PAID')
            ->first();

        if (! $payment) {
            return response()->json([
                'error' => [
                    'code' => 'INVOICE_NOT_VALID',
                    'message' => 'Kode invoice tidak cocok atau pembayaran belum lunas.',
                ],
            ], 422);
        }

        $boothSession->booth_released_at = now();
        $boothSession->save();

        return response()->json([
            'data' => [
                'session_id' => (string) $boothSession->_id,
                'session_number' => $boothSession->session_number,
                'booth_released_at' => $boothSession->booth_released_at?->toISOString(),
            ],
            'message' => 'Pembayaran tervalidasi. Bilik siap untuk antrean berikutnya.',
        ]);
    }

    /**
     * @param  array<int, string>  $frameIds
     * @return array<int, string>
     */
    private function compatibleFrameIds(array $frameIds, int $photoCount): array
    {
        if (! $frameIds) {
            return [];
        }

        return Asset::query()
            ->whereIn('_id', $frameIds)
            ->where('type', 'FRAME')
            ->where('is_active', true)
            ->get()
            ->filter(fn (Asset $frame): bool => $this->frameMatchesPhotoCount($frame, $photoCount))
            ->map(fn (Asset $frame): string => (string) $frame->_id)
            ->values()
            ->all();
    }

    private function frameMatchesPhotoCount(Asset $frame, int $photoCount): bool
    {
        $framePhotoCount = $frame->framePhotoCount();

        return $framePhotoCount === null || $framePhotoCount === $photoCount;
    }
}
