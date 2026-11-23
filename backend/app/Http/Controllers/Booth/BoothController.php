<?php

namespace App\Http\Controllers\Booth;

use App\Http\Controllers\Contract\DashboardController;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Counter;
use App\Models\Kiosk;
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
                $frameLayout = 'single';
                $frame = null;

                foreach ($frameIds as $frameId) {
                    if (isset($frames[$frameId])) {
                        $frame = $frames[$frameId];
                        $frameLayout = $frame->layout ?? 'single';

                        break;
                    }
                }

                $photoCount = (int) ($preset->photo_count ?? 1);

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
                    'frame_name' => $frame?->name,
                    'frame_geometry' => $frame?->frameGeometry($photoCount),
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

    public function storeSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preset_id' => ['required', 'string'],
        ]);

        $kiosk = Kiosk::first();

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
            'preset_snapshot' => Session::presetSnapshot($preset, (string) $request->user()->_id),
            'share_token' => Str::random(32),
            'handoff_token' => Str::random(32),
            'handoff_expires_at' => now()->addMinutes(5),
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
}
