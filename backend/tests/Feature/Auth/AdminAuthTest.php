<?php

namespace Tests\Feature\Auth;

use App\Models\AdminUser;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Autentikasi Admin (FR-001) — AB-73
 *
 * Mencakup semua skenario autentikasi admin sesuai FR-001:
 *
 * A. Email + Password Login
 *    - Login valid → 200 + Bearer token
 *    - Password salah → 401 INVALID_CREDENTIALS
 *    - Email tidak ditemukan → 401 INVALID_CREDENTIALS
 *    - Admin inactive → 401 INVALID_CREDENTIALS
 *    - Validasi input (email format, required fields) → 422
 *
 * B. Google OAuth
 *    - Redirect ke Google → 302
 *    - Callback dengan email terdaftar → redirect frontend + token
 *    - Callback dengan email tidak terdaftar → redirect error not_authorized
 *    - Callback dengan admin inactive → redirect error not_authorized
 *    - Callback dengan user cancel Google → redirect error google_cancelled
 *    - Callback error Google → 500
 *
 * C. GET /auth/me
 *    - Dengan token valid → 200 + profil
 *    - Tanpa token → 401
 *    - Dengan token expired (revoked) → 401
 *
 * D. Logout
 *    - Logout sukses → 200, token direvoke
 *    - Token tidak bisa dipakai setelah logout → 401
 *    - Logout tanpa token → 401
 *
 * E. Token Security
 *    - Token berbeda per session (tidak shared)
 *    - Login baru merevoke token lama
 */
#[Group('auth')]
#[Group('fr-001')]
class AdminAuthTest extends TestCase
{
    use RefreshMongoDatabase;

    // =========================================================================
    // A. EMAIL + PASSWORD LOGIN
    // =========================================================================

    #[Test]
    public function login_with_valid_email_password_returns_bearer_token(): void
    {
        $admin = AdminUser::factory()->create([
            'email' => 'admin@angkasa.dev',
            'password' => 'rahasia123',
            'role' => 'admin',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@angkasa.dev',
            'password' => 'rahasia123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'admin' => ['id', 'name', 'email', 'role'],
                ],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.admin.email', 'admin@angkasa.dev')
            ->assertJsonPath('data.admin.role', 'admin');

        // Pastikan token tersimpan di DB
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => (string) $admin->_id,
        ]);
    }

    #[Test]
    public function login_from_dashboard_origin_does_not_require_csrf_cookie(): void
    {
        AdminUser::factory()->create([
            'email' => 'admin@angkasa.digital',
            'password' => 'rahasia123',
            'role' => 'admin',
        ]);

        $response = $this->withHeaders([
            'Origin' => 'https://dashboard.angkasa.digital',
            'Referer' => 'https://dashboard.angkasa.digital/',
        ])->postJson('/api/auth/login', [
            'email' => 'admin@angkasa.digital',
            'password' => 'rahasia123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'admin' => ['id', 'name', 'email', 'role']]])
            ->assertJsonPath('data.token_type', 'Bearer');
    }

    #[Test]
    public function login_returns_admin_without_password_field(): void
    {
        AdminUser::factory()->create([
            'email' => 'admin@test.com',
            'password' => 'secret',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'secret',
        ]);

        // Password tidak boleh ada di response
        $response->assertStatus(200);
        $this->assertArrayNotHasKey('password', $response->json('data.admin'));
    }

    #[Test]
    public function login_with_wrong_password_returns_401(): void
    {
        AdminUser::factory()->create(['email' => 'admin@test.com']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS')
            ->assertJsonPath('error.message', 'Email atau password salah.');
    }

    #[Test]
    public function login_with_unregistered_email_returns_401(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'tidak-ada@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    #[Test]
    public function login_with_inactive_admin_returns_401(): void
    {
        // Admin inactive tidak ditemukan oleh scopeActive() → INVALID_CREDENTIALS
        // (security: tidak memberitahu user bahwa akun tidak aktif)
        AdminUser::factory()->inactive()->create([
            'email' => 'inactive@test.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'inactive@test.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    #[Test]
    #[DataProvider('invalidLoginInputProvider')]
    public function login_validates_required_fields(array $payload, string $field): void
    {
        $response = $this->postJson('/api/auth/login', $payload);

        $this->assertValidationError($response, $field);
    }

    public static function invalidLoginInputProvider(): array
    {
        return [
            'missing email' => [['password' => 'pass123'], 'email'],
            'missing password' => [['email' => 'admin@test.com'], 'password'],
            'invalid email format' => [['email' => 'bukan-email', 'password' => 'pass'], 'email'],
            'empty email' => [['email' => '', 'password' => 'pass'], 'email'],
            'empty password' => [['email' => 'admin@test.com', 'password' => ''], 'password'],
        ];
    }

    // =========================================================================
    // B. GOOGLE OAUTH
    // =========================================================================

    #[Test]
    public function google_redirect_returns_302_to_google_oauth(): void
    {
        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->once()->andReturnSelf();
        $mockProvider->shouldReceive('scopes')->andReturnSelf();
        $mockProvider->shouldReceive('redirect')->andReturn(
            redirect('https://accounts.google.com/o/oauth2/auth?client_id=test')
        );

        Socialite::shouldReceive('driver')->with('google')->andReturn($mockProvider);

        $response = $this->get('/api/auth/google/redirect');

        $response->assertStatus(302);
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    #[Test]
    public function google_callback_success_redirects_with_handoff_code(): void
    {
        $admin = AdminUser::factory()->create([
            'email' => 'dewa@primakara.ac.id',
            'role' => 'admin',
        ]);

        $this->mockGoogleUser('dewa@primakara.ac.id', 'google-123', 'https://photo.google.com/avatar.jpg');

        $response = $this->get('/api/auth/google/callback');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');

        $this->assertStringContainsString('/auth/callback', $location);
        $this->assertStringContainsString('code=', $location);
        $this->assertStringContainsString('state=', $location);
        $this->assertStringNotContainsString('token=', $location);

        // Google ID dan avatar tersimpan ke database
        $admin->refresh();
        $this->assertEquals('google-123', $admin->google_id);
        $this->assertEquals('https://photo.google.com/avatar.jpg', $admin->avatar);
    }

    #[Test]
    public function google_callback_with_unregistered_email_auto_registers(): void
    {
        $this->mockGoogleUser('operatorbaru@gmail.com');

        $response = $this->get('/api/auth/google/callback');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');

        $this->assertStringContainsString('/auth/callback', $location);
        $this->assertStringContainsString('code=', $location);

        $newAdmin = AdminUser::where('email', 'operatorbaru@gmail.com')->first();
        $this->assertNotNull($newAdmin);
        $this->assertTrue($newAdmin->is_active);
    }

    #[Test]
    public function google_callback_with_inactive_admin_redirects_to_error(): void
    {
        AdminUser::factory()->inactive()->create([
            'email' => 'inactive@primakara.ac.id',
        ]);

        $this->mockGoogleUser('inactive@primakara.ac.id');

        $response = $this->get('/api/auth/google/callback');

        $response->assertStatus(302);
        $this->assertStringContainsString('error=account_inactive', $response->headers->get('Location'));
    }

    #[Test]
    public function register_with_valid_data_creates_admin_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Operator Baru',
            'email' => 'operator.booth@angkasa.digital',
            'password' => 'secret12345',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'admin' => ['id', 'name', 'email', 'role'],
                ],
                'message',
            ]);

        $admin = AdminUser::where('email', 'operator.booth@angkasa.digital')->first();
        $this->assertNotNull($admin);
        $this->assertEquals('Operator Baru', $admin->name);
        $this->assertEquals('admin', $admin->role);
        $this->assertTrue($admin->is_active);
    }

    #[Test]
    public function google_callback_when_user_cancels_redirects_to_error(): void
    {
        $response = $this->get('/api/auth/google/callback?error=access_denied');

        $response->assertStatus(302);
        $this->assertStringContainsString('error=google_cancelled', $response->headers->get('Location'));
    }

    #[Test]
    public function google_callback_handles_socialite_exception(): void
    {
        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andThrow(new \Exception('Invalid state'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($mockProvider);

        $response = $this->getJson('/api/auth/google/callback');

        $response->assertStatus(500)
            ->assertJsonPath('error.code', 'GOOGLE_AUTH_FAILED');
    }

    // =========================================================================
    // C. GET /auth/me
    // =========================================================================

    #[Test]
    public function get_me_returns_full_admin_profile(): void
    {
        $admin = AdminUser::factory()->create([
            'name' => 'Dewa Admin',
            'email' => 'dewa@angkasa.dev',
            'role' => 'superadmin',
            'google_id' => null,
        ]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id', 'name', 'email', 'role',
                    'avatar', 'is_active', 'auth_type', 'created_at',
                ],
            ])
            ->assertJsonPath('data.name', 'Dewa Admin')
            ->assertJsonPath('data.email', 'dewa@angkasa.dev')
            ->assertJsonPath('data.role', 'superadmin')
            ->assertJsonPath('data.auth_type', 'password')
            ->assertJsonPath('data.is_active', true);
    }

    #[Test]
    public function get_me_shows_google_auth_type_for_oauth_admin(): void
    {
        $admin = AdminUser::factory()->create([
            'google_id' => 'ggl-id-789',
            'avatar' => 'https://lh3.google.com/u/0/photo.jpg',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.auth_type', 'google')
            ->assertJsonPath('data.avatar', 'https://lh3.google.com/u/0/photo.jpg');
    }

    #[Test]
    public function get_me_returns_401_without_any_token(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    #[Test]
    public function get_me_does_not_expose_password_hash(): void
    {
        $admin = AdminUser::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/auth/me');

        $data = $response->json('data');
        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
    }

    // =========================================================================
    // D. LOGOUT
    // =========================================================================

    #[Test]
    public function logout_revokes_current_token_and_returns_200(): void
    {
        $admin = AdminUser::factory()->create();
        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/admin/logout');

        $response->assertStatus(200)
            ->assertJsonPath('data.message', 'Logout berhasil.');
    }

    #[Test]
    public function token_cannot_be_used_after_logout(): void
    {
        $admin = AdminUser::factory()->create();
        $token = $admin->createToken('test-token')->plainTextToken;

        // Logout
        $this->withToken($token)->postJson('/api/admin/logout')->assertStatus(200);

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Coba gunakan token yang sama → harus ditolak
        $response = $this->withToken($token)->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    #[Test]
    public function logout_without_token_returns_401(): void
    {
        $response = $this->postJson('/api/admin/logout');

        $response->assertStatus(401);
    }

    #[Test]
    public function logout_only_revokes_current_token_not_all_tokens(): void
    {
        $admin = AdminUser::factory()->create();

        // Buat 2 token untuk admin yang sama (simulasi multi-device)
        $token1 = $admin->createToken('device-1')->plainTextToken;
        $token2 = $admin->createToken('device-2')->plainTextToken;

        // Logout dari device-1
        $this->withToken($token1)->postJson('/api/admin/logout')->assertStatus(200);

        // Device-2 masih bisa akses (token berbeda tidak ikut direvoke)
        // Catatan: AdminLoginController saat ini hapus SEMUA token saat login baru.
        // Tapi logout hanya merevoke token aktif.
        $response = $this->withToken($token2)->getJson('/api/auth/me');
        $response->assertStatus(200);
    }

    // =========================================================================
    // E. TOKEN SECURITY
    // =========================================================================

    #[Test]
    public function new_login_revokes_all_previous_tokens(): void
    {
        $admin = AdminUser::factory()->create([
            'email' => 'admin@angkasa.dev',
            'password' => 'password123',
        ]);

        // Login pertama
        $firstResponse = $this->postJson('/api/auth/login', [
            'email' => 'admin@angkasa.dev',
            'password' => 'password123',
        ]);
        $firstToken = $firstResponse->json('data.token');

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Login kedua → token pertama direvoke
        $this->postJson('/api/auth/login', [
            'email' => 'admin@angkasa.dev',
            'password' => 'password123',
        ]);

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Token pertama tidak bisa dipakai lagi
        $response = $this->withToken($firstToken)->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    #[Test]
    public function different_admins_get_different_tokens(): void
    {
        $admin1 = AdminUser::factory()->create([
            'email' => 'admin1@angkasa.dev',
            'password' => 'pass1',
        ]);
        $admin2 = AdminUser::factory()->create([
            'email' => 'admin2@angkasa.dev',
            'password' => 'pass2',
        ]);

        $token1 = $this->postJson('/api/auth/login', [
            'email' => 'admin1@angkasa.dev', 'password' => 'pass1',
        ])->json('data.token');

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $token2 = $this->postJson('/api/auth/login', [
            'email' => 'admin2@angkasa.dev', 'password' => 'pass2',
        ])->json('data.token');

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // Token harus berbeda
        $this->assertNotEquals($token1, $token2);

        // Token masing-masing hanya valid untuk adminnya sendiri
        $me1 = $this->withToken($token1)->getJson('/api/auth/me')->json('data.email');
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $me2 = $this->withToken($token2)->getJson('/api/auth/me')->json('data.email');

        $this->assertEquals('admin1@angkasa.dev', $me1);
        $this->assertEquals('admin2@angkasa.dev', $me2);
    }

    #[Test]
    public function bearer_token_format_is_correct(): void
    {
        AdminUser::factory()->create([
            'email' => 'admin@angkasa.dev',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@angkasa.dev',
            'password' => 'password123',
        ]);

        $token = $response->json('data.token');

        // Sanctum token format: "{id}|{hash}" — verifikasi minimal ada karakter
        $this->assertNotEmpty($token);
        $this->assertIsString($token);
        $this->assertGreaterThan(20, strlen($token));
    }

    // =========================================================================
    // HELPER
    // =========================================================================

    /**
     * Helper: mock Socialite Google user.
     */
    private function mockGoogleUser(
        string $email,
        string $id = 'google-id-999',
        string $avatar = 'https://google.com/avatar.jpg',
        string $name = 'Test User'
    ): void {
        $googleUser = Mockery::mock('Laravel\Socialite\Two\User');
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getId')->andReturn($id);
        $googleUser->shouldReceive('getAvatar')->andReturn($avatar);
        $googleUser->shouldReceive('getName')->andReturn($name);

        $mockProvider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($mockProvider);
    }
}
