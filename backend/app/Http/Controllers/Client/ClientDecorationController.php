<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientDecorationController extends Controller
{
    /**
     * GET /api/client/session/decoration
     * Ambil data dekorasi sesi client saat ini
     */
    public function show(Request $request): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $decorationData = $session->decoration_data ?? [];
        // Data lama sempat menyimpan foto base64 di decoration_data; jangan ikut kirim.
        unset($decorationData['photos']);

        return response()->json([
            'data' => [
                'decoration_data' => $decorationData,
                'status' => $session->status,
                'photos' => $session->photos ?? [],
            ],
        ]);
    }

    /**
     * PATCH /api/client/session/decoration
     * Update layer dekorasi sesi client saat ini
     */
    public function update(Request $request): JsonResponse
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

        $validated = $request->validate([
            'decoration_data' => ['required', 'array', 'max:200'],
        ]);

        // Foto sesi hanya disimpan sebagai URL Cloudinary di session.photos.
        // Tolak/buang payload photos lama dari kiosk agar base64 tidak masuk MongoDB.
        unset($validated['decoration_data']['photos']);

        $session->decoration_data = $validated['decoration_data'];
        $session->advanceTo('DECORATING');
        $session->phase_started_at = now();
        $session->save();

        return response()->json([
            'data' => [
                'decoration_data' => $session->decoration_data ?? [],
                'status' => $session->status,
            ],
            'message' => 'Dekorasi berhasil disimpan.',
        ]);
    }

    /**
     * POST /api/client/session/decoration/lock
     * Kunci dekorasi sesi client saat ini.
     */
    public function lock(Request $request): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $session->decoration_locked = true;
        $session->save();

        return response()->json([
            'data' => [
                'decoration_locked' => $session->decoration_locked,
            ],
        ]);
    }
}
