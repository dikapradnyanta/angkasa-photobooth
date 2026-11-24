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

        return response()->json([
            'data' => [
                'decoration_data' => $session->decoration_data ?? [],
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

        $validated = $request->validate([
            'decoration_data' => ['required', 'array', 'max:200'],
        ]);

        $session->decoration_data = $validated['decoration_data'];
        $session->advanceTo('DECORATING');
        $session->save();

        return response()->json([
            'data' => [
                'decoration_data' => $session->decoration_data ?? [],
                'status' => $session->status,
            ],
            'message' => 'Dekorasi berhasil disimpan.',
        ]);
    }
}
