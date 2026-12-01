<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientHandoffController extends Controller
{
    /**
     * Tukar handoff token dari QR kiosk menjadi client token sesi.
     */
    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'handoff_token' => ['required', 'string', 'max:64'],
        ]);

        $token = $validated['handoff_token'];
        $session = Session::byHandoffToken($token)->first();

        if (! $session || $session->handoff_used_at || ($session->handoff_expires_at && $session->handoff_expires_at->isPast())) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_INVALID',
                    'message' => 'Token handoff tidak valid atau sudah kedaluwarsa.',
                ],
            ], 403);
        }

        $updated = Session::query()
            ->where('_id', $session->getKey())
            ->where('handoff_token', $token)
            ->whereNull('handoff_used_at')
            ->update(['handoff_used_at' => now(), 'booth_released_at' => now()]);

        if ($updated === 0) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_INVALID',
                    'message' => 'Token handoff sudah dipakai.',
                ],
            ], 403);
        }

        $session->refresh();

        return response()->json([
            'data' => [
                'client_token' => $session->share_token,
                'session_id' => (string) $session->getKey(),
                'share_expires_at' => $session->share_link_expires_at,
            ],
            'message' => 'Handoff berhasil ditukar.',
        ]);
    }
}
