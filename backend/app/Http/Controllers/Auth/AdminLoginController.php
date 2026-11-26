<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Kiosk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Controller untuk autentikasi admin AngkasaBooth.
 *
 * POST /api/auth/register — registrasi admin booth baru
 * POST /api/auth/login    — login, return Sanctum token
 * POST /api/admin/logout  — logout, revoke token aktif
 */
class AdminLoginController extends Controller
{
    /**
     * Registrasi admin booth baru.
     *
     * POST /api/auth/register (FR-001)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $admin = AdminUser::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'is_active' => true,
        ]);

        Kiosk::forAdmin($admin);

        $token = $admin->createToken(
            name: 'admin-token',
            abilities: [$admin->role],
        )->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'admin' => [
                    'id' => $admin->_id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                ],
            ],
            'message' => 'Registrasi admin berhasil.',
        ], 201);
    }

    /**
     * Login admin dan kembalikan Sanctum access token.
     *
     * @throws ValidationException
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Cari admin user yang aktif
        $admin = AdminUser::active()
            ->where('email', $request->email)
            ->first();

        // Validasi password
        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'Email atau password salah.',
                ],
            ], 401);
        }

        // Hapus token lama agar tidak menumpuk (opsional: bisa dipertahankan untuk multi-device)
        $admin->tokens()->delete();

        // Buat Sanctum token baru
        $token = $admin->createToken(
            name: 'admin-token',
            abilities: [$admin->role], // abilities = role (admin / superadmin)
        )->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'admin' => [
                    'id' => $admin->_id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                ],
            ],
        ]);
    }

    /**
     * Logout — revoke token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        // Hapus token yang digunakan saat ini
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'data' => [
                'message' => 'Logout berhasil.',
            ],
        ]);
    }
}
