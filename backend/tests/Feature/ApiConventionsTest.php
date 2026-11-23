<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Preset;
use App\Models\Session;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Tests untuk AB-10 — Konvensi API: Format Error Seragam + Idempotency-Key.
 *
 * Skenario:
 * A. Format error seragam — semua error pakai {"error": {"code": "...", "message": "..."}}
 *    - ValidationException → 422 dengan error.code = VALIDATION_ERROR + error.fields
 *    - Unauthenticated → 401 dengan error.code = UNAUTHENTICATED
 *    - Route tidak ditemukan → 404 dengan error.code = NOT_FOUND
 *
 * B. Data kosong = 200 — list endpoint mengembalikan 200 dengan data = []
 *
 * C. Idempotency-Key middleware
 *    - Request pertama diproses normal
 *    - Request duplikat (key sama) → response sama + header X-Idempotent-Replayed: true
 *    - Key terlalu panjang → 422
 *    - Tanpa key → diproses normal (key opsional)
 *    - Key berbeda pada endpoint sama → diproses sebagai request baru
 */
#[Group('api-conventions')]
class ApiConventionsTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        // Buat admin dan autentikasi via Sanctum (sama dengan pola test lain)
        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    // ─────────────────────────────────────────────────────────
    // A. Format Error Seragam
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function validation_error_returns_formatted_json_with_error_code(): void
    {
        // POST preset tanpa field wajib → 422
        $response = $this->postJson('/api/admin/presets', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'fields'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    #[Test]
    public function validation_error_contains_field_level_errors(): void
    {
        $response = $this->postJson('/api/admin/presets', [
            'name' => '', // kosong, padahal required
        ]);

        $response->assertStatus(422);
        $fields = $response->json('error.fields');
        $this->assertNotEmpty($fields, 'error.fields harus berisi daftar field yang gagal validasi');
        $this->assertArrayHasKey('name', $fields);
    }

    #[Test]
    public function unauthenticated_request_returns_formatted_401(): void
    {
        // Reset auth — akses endpoint admin tanpa token
        $this->refreshApplication();

        $response = $this->getJson('/api/admin/presets');

        $response->assertStatus(401)
            ->assertJsonStructure(['error' => ['code', 'message']])
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function unknown_route_returns_formatted_404(): void
    {
        $response = $this->getJson('/api/this-route-does-not-exist');

        $response->assertStatus(404)
            ->assertJsonStructure(['error' => ['code', 'message']])
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    #[Test]
    public function error_response_never_leaks_stack_trace(): void
    {
        $response = $this->getJson('/api/this-route-does-not-exist');

        // Pastikan tidak ada field debug Laravel default
        $json = $response->json();
        $this->assertArrayNotHasKey('trace', $json);
        $this->assertArrayNotHasKey('exception', $json);
        $this->assertArrayNotHasKey('file', $json);
    }

    // ─────────────────────────────────────────────────────────
    // B. Data kosong = 200
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function empty_preset_list_returns_200_with_empty_data(): void
    {
        $response = $this->getJson('/api/admin/presets');

        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    #[Test]
    public function empty_session_list_returns_200_with_empty_data(): void
    {
        $response = $this->getJson('/api/admin/sessions');

        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    #[Test]
    public function empty_invoice_list_returns_200_with_empty_data(): void
    {
        $response = $this->getJson('/api/admin/invoices');

        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    #[Test]
    public function empty_payment_list_returns_200_with_empty_data(): void
    {
        $response = $this->getJson('/api/admin/payments');

        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    // ─────────────────────────────────────────────────────────
    // C. Idempotency-Key Middleware
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function request_without_idempotency_key_is_processed_normally(): void
    {
        // POST tanpa header — harus diproses normal (key opsional)
        $response = $this->postJson('/api/admin/presets', []);

        // 422 validation error — dari controller, bukan middleware
        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Tidak ada header idempotent replayed
        $this->assertNull($response->headers->get('X-Idempotent-Replayed'));
    }

    #[Test]
    public function idempotency_key_too_long_returns_422(): void
    {
        $tooLongKey = str_repeat('A', 129); // melebihi 128 char

        $response = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $tooLongKey],
        );

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_TOO_LONG');
    }

    #[Test]
    public function idempotency_key_at_max_length_is_accepted(): void
    {
        $maxKey = str_repeat('A', 128); // tepat 128 char — valid

        $response = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $maxKey],
        );

        // Diproses — 422 dari validasi, bukan dari middleware
        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    #[Test]
    public function duplicate_request_with_same_key_returns_cached_response(): void
    {
        $key = 'test-idempotency-key-'.uniqid();

        // Request pertama: body tidak valid → 422
        $first = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $key],
        );
        $first->assertStatus(422);

        // Request kedua dengan key yang sama — harus mengembalikan response cached
        $second = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $key],
        );

        $second->assertStatus(422)
            ->assertHeader('X-Idempotent-Replayed', 'true');

        // Body harus sama
        $this->assertEquals(
            $first->json('error.code'),
            $second->json('error.code'),
        );
    }

    #[Test]
    public function different_idempotency_keys_are_independent_requests(): void
    {
        $key1 = 'key-a-'.uniqid();
        $key2 = 'key-b-'.uniqid();

        $first = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $key1],
        );

        $second = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $key2],
        );

        // Keduanya diproses sebagai request baru — tidak ada header cached
        $this->assertNull($first->headers->get('X-Idempotent-Replayed'));
        $this->assertNull($second->headers->get('X-Idempotent-Replayed'));
    }

    #[Test]
    public function idempotency_prevents_duplicate_resource_creation(): void
    {
        // Siapkan kiosk & preset aktif
        $kiosk = Kiosk::factory()->create();
        $preset = Preset::factory()->create(); // default is_active = true
        $key = 'create-session-'.uniqid();

        $payload = [
            'kiosk_id' => (string) $kiosk->_id,
            'preset_id' => (string) $preset->_id,
        ];

        // Request pertama → 201 Created
        $first = $this->postJson('/api/admin/sessions', $payload, ['Idempotency-Key' => $key]);
        $first->assertStatus(201);

        // Request duplikat → response sama (201) tanpa membuat sesi baru
        $second = $this->postJson('/api/admin/sessions', $payload, ['Idempotency-Key' => $key]);
        $second->assertStatus(201)
            ->assertHeader('X-Idempotent-Replayed', 'true');

        // Hanya ada 1 sesi di database
        $this->assertEquals(1, Session::count(), 'Seharusnya hanya ada 1 sesi meskipun request dikirim 2 kali');
    }

    #[Test]
    public function idempotency_key_is_scoped_to_request_body(): void
    {
        $kioskA = Kiosk::factory()->create();
        $kioskB = Kiosk::factory()->create();
        $preset = Preset::factory()->create();
        $key = 'body-scoped-'.uniqid();

        $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $kioskA->_id,
            'preset_id' => (string) $preset->_id,
        ], ['Idempotency-Key' => $key])->assertCreated();

        $second = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $kioskB->_id,
            'preset_id' => (string) $preset->_id,
        ], ['Idempotency-Key' => $key]);

        $second->assertCreated();
        $this->assertNull($second->headers->get('X-Idempotent-Replayed'));
        $this->assertEquals(2, Session::count());
    }

    #[Test]
    public function idempotency_key_scope_is_per_endpoint(): void
    {
        // Key yang sama di endpoint berbeda tidak saling mempengaruhi
        $key = 'shared-key-'.uniqid();

        // Endpoint 1: POST /api/admin/presets (validasi gagal)
        $r1 = $this->postJson(
            '/api/admin/presets',
            [],
            ['Idempotency-Key' => $key],
        );
        $r1->assertStatus(422);

        // Endpoint 2: POST /api/admin/sessions (validasi gagal — berbeda dari preset)
        $r2 = $this->postJson(
            '/api/admin/sessions',
            [],
            ['Idempotency-Key' => $key],
        );
        $r2->assertStatus(422);

        // r2 BUKAN replayed dari r1 — karena path berbeda
        $this->assertNull(
            $r2->headers->get('X-Idempotent-Replayed'),
            'Idempotency-Key seharusnya scoped per endpoint, bukan global'
        );
    }
}
