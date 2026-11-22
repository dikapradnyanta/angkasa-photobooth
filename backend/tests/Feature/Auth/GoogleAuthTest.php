<?php

namespace Tests\Feature\Auth;

use App\Models\AdminUser;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Google Auth + GET /auth/me — AB-08
 *
 * Test mencakup:
 * 1. Redirect ke Google berjalan (response 302)
 * 2. Callback berhasil — admin ditemukan → buat token
 * 3. Callback gagal — email tidak terdaftar → redirect error
 * 4. GET /auth/me — return profil admin yang login
 * 5. GET /auth/me — 401 jika tidak ada token
 *
 * Catatan: Google OAuth Socialite di-mock untuk menghindari real HTTP call.
 */
class GoogleAuthTest extends TestCase
{
    use RefreshMongoDatabase;

    // ─────────────────────────────────────────────────────────────
    // REDIRECT TESTS
    // ─────────────────────────────────────────────────────────────

    #[Test]
    public function google_redirect_returns_302_to_google(): void
    {
        // Mock Socialite agar tidak redirect ke Google beneran
        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->once()->andReturnSelf();
        $mockProvider->shouldReceive('scopes')->andReturnSelf();
        $mockProvider->shouldReceive('redirect')->andReturn(
            redirect('https://accounts.google.com/o/oauth2/auth?mock=true')
        );

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        $response = $this->get('/api/auth/google/redirect');

        $response->assertStatus(302);
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    // ─────────────────────────────────────────────────────────────
    // CALLBACK TESTS
    // ─────────────────────────────────────────────────────────────

    #[Test]
    public function google_callback_creates_token_for_registered_admin(): void
    {
        // Buat admin yang email-nya sudah terdaftar
        $admin = AdminUser::factory()->create([
            'email' => 'dewa@primakara.ac.id',
            'name' => 'Dewa Admin',
        ]);

        // Mock Google user yang dikembalikan Socialite
        $googleUser = Mockery::mock('Laravel\Socialite\Two\User');
        $googleUser->shouldReceive('getEmail')->andReturn('dewa@primakara.ac.id');
        $googleUser->shouldReceive('getId')->andReturn('google-id-12345');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.google.com/photo.jpg');
        $googleUser->shouldReceive('getName')->andReturn('Dewa Admin Google');

        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        $response = $this->get('/api/auth/google/callback');

        // Harus redirect ke frontend dengan kode handoff, bukan token
        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('/auth/callback', $location);
        $this->assertStringContainsString('code=', $location);
        $this->assertStringContainsString('state=', $location);
        $this->assertStringNotContainsString('token=', $location);

        // Admin harus diupdate dengan google_id
        $admin->refresh();
        $this->assertEquals('google-id-12345', $admin->google_id);
        $this->assertNotNull($admin->avatar);
    }

    #[Test]
    public function google_callback_auto_registers_new_admin_user(): void
    {
        // Email Google baru yang belum ada di admin_users
        $googleUser = Mockery::mock('Laravel\Socialite\Two\User');
        $googleUser->shouldReceive('getEmail')->andReturn('operatorbaru@gmail.com');
        $googleUser->shouldReceive('getId')->andReturn('google-id-new-999');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.google.com/new.jpg');
        $googleUser->shouldReceive('getName')->andReturn('Operator Baru');

        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        $response = $this->get('/api/auth/google/callback');

        // Harus auto-register dan redirect ke frontend dengan kode handoff
        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('/auth/callback', $location);
        $this->assertStringContainsString('code=', $location);
        $this->assertStringContainsString('state=', $location);

        // Pastikan akun admin baru telah dibuat di database
        $newAdmin = AdminUser::where('email', 'operatorbaru@gmail.com')->first();
        $this->assertNotNull($newAdmin);
        $this->assertEquals('Operator Baru', $newAdmin->name);
        $this->assertEquals('google-id-new-999', $newAdmin->google_id);
        $this->assertEquals('admin', $newAdmin->role);
        $this->assertTrue($newAdmin->is_active);
    }

    #[Test]
    public function google_callback_rejects_inactive_admin(): void
    {
        // Admin ada tapi tidak aktif
        AdminUser::factory()->inactive()->create([
            'email' => 'inactive@primakara.ac.id',
        ]);

        $googleUser = Mockery::mock('Laravel\Socialite\Two\User');
        $googleUser->shouldReceive('getEmail')->andReturn('inactive@primakara.ac.id');

        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        $response = $this->get('/api/auth/google/callback');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('error=account_inactive', $location);
    }

    #[Test]
    public function google_callback_handles_user_cancel(): void
    {
        $response = $this->get('/api/auth/google/callback?error=access_denied&error_description=Access+denied');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('error=google_cancelled', $location);
    }

    // ─────────────────────────────────────────────────────────────
    // GET /auth/me TESTS
    // ─────────────────────────────────────────────────────────────

    #[Test]
    public function get_me_returns_admin_profile(): void
    {
        $admin = AdminUser::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'role', 'avatar', 'is_active', 'auth_type', 'created_at'],
            ])
            ->assertJsonPath('data.email', 'admin@test.com')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.auth_type', 'password');
    }

    #[Test]
    public function get_me_shows_google_auth_type_for_google_user(): void
    {
        $admin = AdminUser::factory()->create([
            'google_id' => 'ggl-123456',
            'avatar' => 'https://lh3.google.com/photo.jpg',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.auth_type', 'google')
            ->assertJsonPath('data.avatar', 'https://lh3.google.com/photo.jpg');
    }

    #[Test]
    public function get_me_returns_401_without_token(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    #[Test]
    public function get_admin_me_also_returns_profile(): void
    {
        // /api/admin/me adalah alias untuk profil admin
        $admin = AdminUser::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role']]);
    }
}
