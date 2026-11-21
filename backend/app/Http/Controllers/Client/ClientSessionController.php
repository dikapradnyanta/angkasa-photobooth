<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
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

        $validated = $request->validate([
            'photos' => ['required', 'array'],
            'preset' => ['sometimes', 'nullable', 'string'],
            'themeId' => ['sometimes', 'nullable', 'string'],
            'frameColor' => ['sometimes', 'nullable', 'string'],
        ]);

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
