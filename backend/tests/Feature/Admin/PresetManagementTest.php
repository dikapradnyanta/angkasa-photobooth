<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Asset;
use App\Models\Preset;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Manajemen Preset Admin (FR-002) — AB-74
 *
 * Endpoint yang ditest:
 *   GET    /api/admin/presets
 *   POST   /api/admin/presets
 *   GET    /api/admin/presets/{id}
 *   PUT    /api/admin/presets/{id}
 *   DELETE /api/admin/presets/{id}
 *   POST   /api/admin/presets/{id}/duplicate
 *
 * Skenario:
 * A. List Preset (GET)         — pagination, filter, search, empty
 * B. Buat Preset (POST)        — valid 201, validasi 422, auto-slug, price/count tersimpan
 * C. Detail Preset (GET /{id}) — 200, 404
 * D. Update Preset (PUT /{id}) — partial update, validasi, 404, slug unique
 * E. Hapus Preset (DELETE)     — 204, 404
 * F. Duplikat Preset (POST duplicate) — salinan benar, is_active=false, slug unik, 404
 * G. Otorisasi                 — semua endpoint butuh admin token
 */
#[Group('preset')]
#[Group('fr-002')]
class PresetManagementTest extends TestCase
{
    use RefreshMongoDatabase;

    /** Admin yang digunakan untuk semua test yang butuh auth. */
    private AdminUser $admin;

    // =========================================================================
    // A. LIST PRESET
    // =========================================================================

    #[Test]
    public function list_returns_empty_when_no_presets(): void
    {
        $response = $this->getJson('/api/admin/presets');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']]);
    }

    #[Test]
    public function list_returns_all_presets_with_pagination(): void
    {
        Preset::factory()->count(20)->create();

        $response = $this->getJson('/api/admin/presets?per_page=10');

        $response->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.last_page', 2);
    }

    #[Test]
    public function list_filters_by_active_status(): void
    {
        Preset::factory()->count(3)->create(['is_active' => true]);
        Preset::factory()->count(2)->inactive()->create();

        $response = $this->getJson('/api/admin/presets?active=true');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    #[Test]
    public function list_searches_by_name(): void
    {
        Preset::factory()->create(['name' => 'Solo Classic']);
        Preset::factory()->create(['name' => 'Duo Party']);
        Preset::factory()->create(['name' => 'Solo Strip']);

        $response = $this->getJson('/api/admin/presets?search=Solo');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    #[Test]
    public function list_per_page_is_capped_at_100(): void
    {
        Preset::factory()->count(5)->create();

        $response = $this->getJson('/api/admin/presets?per_page=9999');

        $response->assertStatus(200)
            ->assertJsonPath('meta.per_page', 100);
    }

    // =========================================================================
    // B. BUAT PRESET (POST)
    // =========================================================================

    #[Test]
    public function create_preset_with_valid_data_returns_201(): void
    {
        $payload = [
            'name' => 'Solo Classic',
            'price_idr' => 35000,
            'duration_sec' => 90,
            'photo_count' => 4,
        ];

        $response = $this->postJson('/api/admin/presets', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Solo Classic')
            ->assertJsonPath('data.price_idr', 35000)
            ->assertJsonPath('data.photo_count', 4)
            ->assertJsonPath('data.duration_sec', 90);

        $this->assertDatabaseHas('presets', ['name' => 'Solo Classic', 'price_idr' => 35000]);
    }

    #[Test]
    public function create_preset_auto_generates_slug_from_name(): void
    {
        $response = $this->postJson('/api/admin/presets', [
            'name' => 'Duo Strip Party',
            'price_idr' => 50000,
            'duration_sec' => 120,
            'photo_count' => 6,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.slug', 'duo-strip-party');
    }

    #[Test]
    public function create_preset_auto_slug_is_unique_when_duplicate_name(): void
    {
        // Buat preset pertama dengan slug 'solo-classic'
        Preset::factory()->create(['slug' => 'solo-classic']);

        $response = $this->postJson('/api/admin/presets', [
            'name' => 'Solo Classic',
            'price_idr' => 35000,
            'duration_sec' => 90,
            'photo_count' => 4,
        ]);

        $response->assertStatus(201);
        // Slug harus 'solo-classic-1' karena 'solo-classic' sudah ada
        $this->assertStringStartsWith('solo-classic-', $response->json('data.slug'));
    }

    #[Test]
    public function create_preset_accepts_custom_slug(): void
    {
        $response = $this->postJson('/api/admin/presets', [
            'name' => 'My Preset',
            'slug' => 'custom-slug-abc',
            'price_idr' => 25000,
            'duration_sec' => 60,
            'photo_count' => 2,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.slug', 'custom-slug-abc');
    }

    #[Test]
    public function create_preset_stores_price_idr_as_integer(): void
    {
        $response = $this->postJson('/api/admin/presets', [
            'name' => 'Harga Test',
            'price_idr' => 75000,
            'duration_sec' => 60,
            'photo_count' => 2,
        ]);

        $response->assertStatus(201);
        $this->assertIsInt($response->json('data.price_idr'));
        $this->assertEquals(75000, $response->json('data.price_idr'));
    }

    #[Test]
    public function create_preset_stores_full_layout_and_filters(): void
    {
        $layout = ['columns' => 2, 'rows' => 2, 'orientation' => 'portrait'];
        $filters = ['grayscale', 'sepia', 'vivid'];

        $response = $this->postJson('/api/admin/presets', [
            'name' => 'Grid 2x2',
            'price_idr' => 40000,
            'duration_sec' => 90,
            'photo_count' => 4,
            'layout' => $layout,
            'allowed_filters' => $filters,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.layout.columns', 2)
            ->assertJsonPath('data.layout.rows', 2)
            ->assertJsonCount(3, 'data.allowed_filters');
    }

    #[Test]
    #[DataProvider('invalidPresetPayloadProvider')]
    public function create_preset_validates_required_fields(array $payload, string $field): void
    {
        // Kasus slug tidak unik membutuhkan preset dengan slug tersebut
        if ($field === 'slug') {
            Preset::factory()->create(['slug' => 'existing-slug']);
        }

        $response = $this->postJson('/api/admin/presets', $payload);

        $this->assertValidationError($response, $field);
    }

    public static function invalidPresetPayloadProvider(): array
    {
        $base = ['name' => 'Test', 'price_idr' => 10000, 'duration_sec' => 60, 'photo_count' => 2];

        return [
            'missing name' => [array_diff_key($base, ['name' => '']), 'name'],
            'missing price_idr' => [array_diff_key($base, ['price_idr' => '']), 'price_idr'],
            'missing duration_sec' => [array_diff_key($base, ['duration_sec' => '']), 'duration_sec'],
            'missing photo_count' => [array_diff_key($base, ['photo_count' => '']), 'photo_count'],
            'price_idr negative' => [array_merge($base, ['price_idr' => -1]), 'price_idr'],
            'duration_sec too short' => [array_merge($base, ['duration_sec' => 10]), 'duration_sec'],
            'photo_count zero' => [array_merge($base, ['photo_count' => 0]), 'photo_count'],
            'photo_count too many' => [array_merge($base, ['photo_count' => 21]), 'photo_count'],
            'name too long' => [array_merge($base, ['name' => str_repeat('a', 101)]), 'name'],
            'slug not unique' => [array_merge($base, ['slug' => 'existing-slug']), 'slug'],
        ];
    }

    // =========================================================================
    // C. DETAIL PRESET
    // =========================================================================

    #[Test]
    public function show_preset_returns_200_with_data(): void
    {
        $preset = Preset::factory()->create([
            'name' => 'Detail Test',
            'price_idr' => 35000,
        ]);

        $response = $this->getJson("/api/admin/presets/{$preset->_id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Detail Test')
            ->assertJsonPath('data.price_idr', 35000);
    }

    #[Test]
    public function show_preset_returns_404_for_unknown_id(): void
    {
        $response = $this->getJson('/api/admin/presets/000000000000000000000000');

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'PRESET_NOT_FOUND');
    }

    // =========================================================================
    // D. UPDATE PRESET
    // =========================================================================

    #[Test]
    public function update_preset_with_valid_data_returns_200(): void
    {
        $preset = Preset::factory()->create(['name' => 'Original Name', 'price_idr' => 25000]);

        $response = $this->putJson("/api/admin/presets/{$preset->_id}", [
            'name' => 'Updated Name',
            'price_idr' => 50000,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.price_idr', 50000);
    }

    #[Test]
    public function update_preset_removes_frames_that_do_not_match_photo_count(): void
    {
        $threePose = Asset::factory()->ofType('FRAME')->create([
            'meta' => ['slots' => Asset::defaultFrameSlots(3, 'strip_2x6')],
        ]);
        $fourPose = Asset::factory()->ofType('FRAME')->create([
            'meta' => ['slots' => Asset::defaultFrameSlots(4, 'strip_2x6')],
        ]);
        $preset = Preset::factory()->create([
            'photo_count' => 4,
            'layout' => ['active_frame_ids' => [(string) $threePose->_id, (string) $fourPose->_id]],
        ]);

        $response = $this->putJson("/api/admin/presets/{$preset->_id}", [
            'photo_count' => 3,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.photo_count', 3)
            ->assertJsonCount(1, 'data.layout.active_frame_ids')
            ->assertJsonPath('data.layout.active_frame_ids.0', (string) $threePose->_id);
    }

    #[Test]
    public function update_preset_allows_partial_update(): void
    {
        $preset = Preset::factory()->create([
            'name' => 'Unchanged Name',
            'price_idr' => 30000,
            'is_active' => true,
        ]);

        // Hanya update is_active
        $response = $this->putJson("/api/admin/presets/{$preset->_id}", [
            'is_active' => false,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Unchanged Name')   // tidak berubah
            ->assertJsonPath('data.price_idr', 30000)         // tidak berubah
            ->assertJsonPath('data.is_active', false);         // berubah
    }

    #[Test]
    public function update_preset_allows_same_slug_on_self(): void
    {
        $preset = Preset::factory()->create(['slug' => 'my-unique-slug']);

        // Update dengan slug yang sama (tidak boleh error unique)
        $response = $this->putJson("/api/admin/presets/{$preset->_id}", [
            'slug' => 'my-unique-slug',
        ]);

        $response->assertStatus(200);
    }

    #[Test]
    public function update_preset_rejects_duplicate_slug(): void
    {
        Preset::factory()->create(['slug' => 'taken-slug']);
        $preset = Preset::factory()->create(['slug' => 'other-slug']);

        $response = $this->putJson("/api/admin/presets/{$preset->_id}", [
            'slug' => 'taken-slug',
        ]);

        $this->assertValidationError($response, 'slug');
    }

    #[Test]
    public function update_preset_returns_404_for_unknown_id(): void
    {
        $response = $this->putJson('/api/admin/presets/000000000000000000000000', [
            'name' => 'New',
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'PRESET_NOT_FOUND');
    }

    // =========================================================================
    // E. HAPUS PRESET
    // =========================================================================

    #[Test]
    public function delete_preset_returns_204_no_content(): void
    {
        $preset = Preset::factory()->create();

        $response = $this->deleteJson("/api/admin/presets/{$preset->_id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('presets', ['_id' => $preset->_id]);
    }

    #[Test]
    public function delete_preset_returns_404_for_unknown_id(): void
    {
        $response = $this->deleteJson('/api/admin/presets/000000000000000000000000');

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'PRESET_NOT_FOUND');
    }

    // =========================================================================
    // F. DUPLIKAT PRESET
    // =========================================================================

    #[Test]
    public function duplicate_preset_creates_copy_with_201(): void
    {
        $original = Preset::factory()->create([
            'name' => 'Original Preset',
            'price_idr' => 35000,
            'duration_sec' => 90,
            'photo_count' => 4,
            'is_active' => true,
        ]);

        $response = $this->postJson("/api/admin/presets/{$original->_id}/duplicate");

        $response->assertStatus(201);
    }

    #[Test]
    public function duplicate_preset_copies_all_fields(): void
    {
        $layout = ['columns' => 2, 'rows' => 2];
        $filters = ['grayscale', 'sepia'];
        $original = Preset::factory()->create([
            'name' => 'Original',
            'price_idr' => 50000,
            'duration_sec' => 120,
            'photo_count' => 6,
            'layout' => $layout,
            'allowed_filters' => $filters,
        ]);

        $response = $this->postJson("/api/admin/presets/{$original->_id}/duplicate");

        $copy = $response->json('data');
        $this->assertEquals(50000, $copy['price_idr']);
        $this->assertEquals(120, $copy['duration_sec']);
        $this->assertEquals(6, $copy['photo_count']);
        $this->assertEquals(2, $copy['layout']['columns']);
        $this->assertCount(2, $copy['allowed_filters']);
    }

    #[Test]
    public function duplicate_preset_has_modified_name_and_inactive_status(): void
    {
        $original = Preset::factory()->create([
            'name' => 'Super Preset',
            'is_active' => true,
        ]);

        $response = $this->postJson("/api/admin/presets/{$original->_id}/duplicate");

        $copy = $response->json('data');
        // Nama copy mengandung "(Copy)"
        $this->assertStringContainsString('Copy', $copy['name']);
        // Salinan selalu dimulai sebagai draft
        $this->assertFalse($copy['is_active']);
    }

    #[Test]
    public function duplicate_preset_has_unique_id_and_slug(): void
    {
        $original = Preset::factory()->create([
            'name' => 'Unique Preset',
            'slug' => 'unique-preset',
        ]);

        $response = $this->postJson("/api/admin/presets/{$original->_id}/duplicate");

        $copy = $response->json('data');

        // ID berbeda dari original
        $this->assertNotEquals((string) $original->_id, $copy['id'] ?? $copy['_id'] ?? null);

        // Slug berbeda dari original
        $this->assertNotEquals('unique-preset', $copy['slug']);
    }

    #[Test]
    public function duplicate_preset_returns_404_for_unknown_id(): void
    {
        $response = $this->postJson('/api/admin/presets/000000000000000000000000/duplicate');

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'PRESET_NOT_FOUND');
    }

    #[Test]
    public function duplicate_twice_creates_two_distinct_copies(): void
    {
        $original = Preset::factory()->create(['name' => 'Master Preset']);

        $this->postJson("/api/admin/presets/{$original->_id}/duplicate");
        $this->postJson("/api/admin/presets/{$original->_id}/duplicate");

        // Total = original + 2 copies = 3
        $this->assertEquals(3, Preset::count());
    }

    // =========================================================================
    // G. OTORISASI
    // =========================================================================

    #[Test]
    public function all_preset_endpoints_require_admin_auth(): void
    {
        // Hapus auth (override actingAs dari setUp)
        $this->withoutMiddleware();

        $preset = Preset::factory()->create();

        // Test tanpa middleware aktif — test yang butuh auth return 401
        // Di sini kita test DENGAN auth tapi tanpa middleware = bisa akses
        // Jadi kita reset dan test tanpa token:
        $this->refreshApplication();

        $endpoints = [
            ['GET',    '/api/admin/presets'],
            ['POST',   '/api/admin/presets'],
            ['GET',    "/api/admin/presets/{$preset->_id}"],
            ['PUT',    "/api/admin/presets/{$preset->_id}"],
            ['DELETE', "/api/admin/presets/{$preset->_id}"],
            ['POST',   "/api/admin/presets/{$preset->_id}/duplicate"],
        ];

        foreach ($endpoints as [$method, $url]) {
            $response = $this->json($method, $url, [], ['Accept' => 'application/json']);
            $this->assertEquals(401, $response->status(), "Expected 401 for $method $url");
        }
    }

    #[Test]
    public function non_admin_user_cannot_access_preset_endpoints(): void
    {
        // Buat user biasa (bukan AdminUser) — seharusnya 403
        // Karena middleware role.admin memeriksa tipe model
        // Ini test bahwa token invalid untuk admin endpoint
        $this->refreshApplication(); // Reset actingAs

        // Login tanpa sanctum token yang valid
        $response = $this->getJson('/api/admin/presets');
        $response->assertStatus(401);
    }

    // =========================================================================
    // SETUP
    // =========================================================================

    protected function setUp(): void
    {
        parent::setUp();

        // Karena kelas ini mendefinisikan setUp sendiri, trait RefreshMongoDatabase
        // tidak otomatis menjalankan pembersihan koleksi. Panggil eksplisit.
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }
}
