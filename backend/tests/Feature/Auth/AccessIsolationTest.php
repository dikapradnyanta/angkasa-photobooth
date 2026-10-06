<?php

namespace Tests\Feature\Auth;

use App\Models\AdminUser;
use App\Models\Session;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: Isolasi Akses AB-07
 *
 * Memastikan middleware auth bekerja dengan benar:
 * 1. Admin endpoint hanya bisa diakses admin terauthentikasi
 * 2. Client endpoint hanya bisa diakses via share_token yang valid
 * 3. Tidak ada cross-access (admin token tidak bisa ke client endpoint tanpa token, dst.)
 */
class AccessIsolationTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // ADMIN ENDPOINT TESTS
    // =========================================================================

    #[Test]
    public function admin_endpoint_requires_authentication(): void
    {
        // Tanpa token apapun → 401
        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(401);
    }

    #[Test]
    public function admin_endpoint_rejects_regular_user_token(): void
    {
        // Login sebagai user biasa (bukan AdminUser) → 403
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    #[Test]
    public function admin_endpoint_rejects_inactive_admin(): void
    {
        // Admin tidak aktif → 403
        $admin = AdminUser::factory()->inactive()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
    }

    #[Test]
    public function active_admin_can_access_admin_endpoint(): void
    {
        // Admin aktif → 200
        $admin = AdminUser::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $admin->email);
    }

    #[Test]
    public function superadmin_can_access_admin_endpoint(): void
    {
        // Superadmin → 200
        $superAdmin = AdminUser::factory()->superAdmin()->create();
        Sanctum::actingAs($superAdmin);

        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(200);
    }

    // =========================================================================
    // LOGIN / LOGOUT TESTS
    // =========================================================================

    #[Test]
    public function admin_can_login_with_valid_credentials(): void
    {
        $admin = AdminUser::factory()->create([
            'email' => 'admin@test.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['token', 'token_type', 'admin' => ['id', 'name', 'email', 'role']],
            ])
            ->assertJsonPath('data.token_type', 'Bearer');
    }

    #[Test]
    public function login_rejects_wrong_password(): void
    {
        AdminUser::factory()->create(['email' => 'admin@test.com']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    #[Test]
    public function login_rejects_inactive_admin(): void
    {
        // Admin tidak aktif tidak ditemukan oleh scopeActive() → INVALID_CREDENTIALS
        AdminUser::factory()->inactive()->create([
            'email' => 'inactive@test.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'inactive@test.com',
            'password' => 'secret123',
        ]);

        // scopeActive() tidak menemukan inactive admin
        // → dianggap salah kredensial (lebih aman dari memberitahu akun tidak aktif)
        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    #[Test]
    public function admin_can_logout(): void
    {
        $admin = AdminUser::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/logout');

        $response->assertStatus(200)
            ->assertJsonPath('data.message', 'Logout berhasil.');
    }

    // =========================================================================
    // CLIENT ENDPOINT TESTS
    // =========================================================================

    #[Test]
    public function client_endpoint_rejects_missing_token(): void
    {
        // Tanpa token → 401
        $response = $this->getJson('/api/client/session');

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'TOKEN_MISSING');
    }

    #[Test]
    public function client_endpoint_rejects_invalid_token(): void
    {
        // Token tidak ada di DB → 403
        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'token-yang-tidak-ada',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'TOKEN_INVALID');
    }

    #[Test]
    public function client_can_access_session_with_valid_token(): void
    {
        // Buat sesi dengan share_token diketahui
        $session = Session::factory()->withToken('valid-token-abc123')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'valid-token-abc123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.share_token', 'valid-token-abc123');
    }

    #[Test]
    public function client_can_pass_token_via_query_param(): void
    {
        Session::factory()->withToken('query-token-xyz')->create();

        $response = $this->getJson('/api/client/session?share_token=query-token-xyz');

        $response->assertStatus(200);
    }

    #[Test]
    public function client_endpoint_rejects_expired_session_token(): void
    {
        // Sesi expired → 410 Gone
        $session = Session::factory()->expired()->withToken('expired-token-999')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'expired-token-999',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    #[Test]
    public function client_endpoint_rejects_cancelled_session_token(): void
    {
        // Sesi cancelled → 410 Gone
        Session::factory()->cancelled()->withToken('cancelled-token-888')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'cancelled-token-888',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    // =========================================================================
    // CROSS-ACCESS ISOLATION TESTS
    // =========================================================================

    #[Test]
    public function admin_token_cannot_access_client_endpoint_without_share_token(): void
    {
        // Admin yang login tidak bisa akses endpoint client tanpa share_token
        $admin = AdminUser::factory()->create();
        Sanctum::actingAs($admin);

        // Tanpa X-Client-Token → 401 (middleware client.token bekerja independen)
        $response = $this->getJson('/api/client/session');

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'TOKEN_MISSING');
    }

    #[Test]
    public function client_token_cannot_access_admin_endpoint(): void
    {
        // Share token tidak bisa mengakses endpoint admin
        Session::factory()->withToken('client-trying-admin')->create();

        // Coba akses /api/admin/me tanpa Sanctum token
        $response = $this->getJson('/api/admin/me');

        // Ditolak oleh auth:sanctum → 401
        $response->assertStatus(401);
    }

    #[Test]
    public function public_endpoint_accessible_without_auth(): void
    {
        // Health check tidak perlu auth
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }
}
