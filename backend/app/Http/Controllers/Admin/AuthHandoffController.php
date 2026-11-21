<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Membuat kode handoff sekali pakai untuk memindahkan sesi login admin
 * ke aplikasi lain (dashboard / booth / decoration) tanpa mengirim token asli.
 */
class AuthHandoffController extends Controller
{
    private const TTL_SECONDS = 60;

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'audience' => ['required', Rule::in(['dashboard', 'booth', 'decoration'])],
            'state' => ['required', 'string', 'max:128'],
        ]);

        $audience = $validated['audience'];
        $code = Str::random(40);

        Cache::put('auth:handoff:'.$code, [
            'admin_id' => (string) $request->user()->_id,
            'audience' => $audience,
            'state' => $validated['state'],
        ], now()->addSeconds(self::TTL_SECONDS));

        return response()->json([
            'data' => [
                'code' => $code,
                'state' => $validated['state'],
                'audience' => $audience,
                'redirect_uri' => $this->redirectUri($audience),
                'expires_in' => self::TTL_SECONDS,
            ],
        ], 201);
    }

    private function redirectUri(string $audience): string
    {
        $key = match ($audience) {
            'dashboard' => 'app.frontend_url',
            'booth' => 'app.booth_url',
            'decoration' => 'app.decoration_url',
        };

        return rtrim((string) config($key), '/');
    }
}
