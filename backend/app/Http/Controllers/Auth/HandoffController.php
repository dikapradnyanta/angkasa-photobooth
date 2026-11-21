<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Menukar kode handoff sekali pakai menjadi token Sanctum.
 *
 * Kode dijamin sekali pakai Cache::pull, ber-TTL pendek, terikat audience,
 * state, dan origin aplikasi tujuan. Token yang dikembalikan dibatasi
 * abilities sesuai audience (booth/decoration tidak mendapat token admin penuh).
 */
class HandoffController extends Controller
{
    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:128'],
            'state' => ['required', 'string', 'max:128'],
            'audience' => ['required', Rule::in(['dashboard', 'booth', 'decoration'])],
        ]);

        $payload = Cache::pull('auth:handoff:'.$validated['code']);

        if (! is_array($payload)) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_INVALID',
                    'message' => 'Kode handoff tidak valid atau sudah dipakai.',
                ],
            ], 403);
        }

        if (! hash_equals((string) $payload['state'], (string) $validated['state'])) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_STATE_MISMATCH',
                    'message' => 'State handoff tidak cocok.',
                ],
            ], 403);
        }

        if ($payload['audience'] !== $validated['audience']) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_AUDIENCE_MISMATCH',
                    'message' => 'Kode handoff tidak ditujukan untuk aplikasi ini.',
                ],
            ], 403);
        }

        if (! $this->isAllowedOrigin($request, $validated['audience'])) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_ORIGIN_INVALID',
                    'message' => 'Origin permintaan tidak diizinkan.',
                ],
            ], 403);
        }

        $admin = AdminUser::find((string) $payload['admin_id']);

        if (! $admin || ! $admin->is_active) {
            return response()->json([
                'error' => [
                    'code' => 'HANDOFF_ADMIN_INVALID',
                    'message' => 'Admin tidak aktif atau tidak ditemukan.',
                ],
            ], 403);
        }

        $abilities = match ($validated['audience']) {
            'dashboard' => ['admin'],
            'booth' => ['booth'],
            'decoration' => ['decoration'],
        };

        $token = $admin->createToken(
            name: $validated['audience'].'-handoff-token',
            abilities: $abilities,
        )->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'abilities' => $abilities,
            ],
        ]);
    }

    private function isAllowedOrigin(Request $request, string $audience): bool
    {
        $origin = rtrim((string) $request->header('Origin'), '/');

        if ($origin === '') {
            return true;
        }

        $key = match ($audience) {
            'dashboard' => 'app.frontend_url',
            'booth' => 'app.booth_url',
            'decoration' => 'app.decoration_url',
        };

        if (hash_equals(rtrim((string) config($key), '/'), $origin)) {
            return true;
        }

        foreach (config('cors.allowed_origins', []) as $allowed) {
            if (hash_equals(rtrim((string) $allowed, '/'), $origin)) {
                return true;
            }
        }

        foreach (config('cors.allowed_origins_patterns', []) as $pattern) {
            if (preg_match((string) $pattern, $origin) === 1) {
                return true;
            }
        }

        return false;
    }
}
