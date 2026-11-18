<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Setting;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('settings')]
#[Group('ab21')]
class SettingTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['settings', 'admin_users']);
        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    // =========================================================================
    // Helper
    // =========================================================================

    private function makeSetting(array $overrides = []): Setting
    {
        return Setting::create(array_merge([
            'key' => 'test.setting.'.uniqid(),
            'value' => 'test-value',
            'type' => 'STRING',
            'description' => 'Setting untuk test',
            'is_public' => false,
        ], $overrides));
    }

    // =========================================================================
    // A. LIST — GET /api/admin/settings
    // =========================================================================

    #[Test]
    public function list_returns_200_with_correct_structure(): void
    {
        $this->makeSetting(['key' => 'dashboard.daily_session_target', 'value' => 120, 'type' => 'INT']);

        $response = $this->getJson('/api/admin/settings');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['key', 'value', 'type', 'description', 'is_public', 'updated_at'],
                ],
            ]);
    }

    #[Test]
    public function list_returns_empty_when_no_settings(): void
    {
        $response = $this->getJson('/api/admin/settings');
        $response->assertStatus(200)
            ->assertJsonPath('data', []);
    }

    #[Test]
    public function list_returns_all_settings_ordered_by_key(): void
    {
        $this->makeSetting(['key' => 'z.last']);
        $this->makeSetting(['key' => 'a.first']);
        $this->makeSetting(['key' => 'm.middle']);

        $response = $this->getJson('/api/admin/settings');
        $response->assertStatus(200);

        $keys = collect($response->json('data'))->pluck('key')->all();
        $sorted = $keys;
        sort($sorted);
        $this->assertEquals($sorted, $keys, 'Settings harus diurutkan berdasarkan key ASC');
    }

    #[Test]
    public function list_filter_by_is_public(): void
    {
        $this->makeSetting(['key' => 'public.setting', 'is_public' => true]);
        $this->makeSetting(['key' => 'private.setting', 'is_public' => false]);

        $response = $this->getJson('/api/admin/settings?is_public=true');
        $response->assertStatus(200);

        $items = $response->json('data');
        $this->assertCount(1, $items);
        $this->assertEquals('public.setting', $items[0]['key']);
        $this->assertTrue($items[0]['is_public']);
    }

    // =========================================================================
    // B. SHOW — GET /api/admin/settings/{key}
    // =========================================================================

    #[Test]
    public function show_returns_setting_by_key(): void
    {
        $this->makeSetting([
            'key' => 'dashboard.daily_session_target',
            'value' => 120,
            'type' => 'INT',
        ]);

        $response = $this->getJson('/api/admin/settings/dashboard.daily_session_target');
        $response->assertStatus(200)
            ->assertJsonPath('data.key', 'dashboard.daily_session_target')
            ->assertJsonPath('data.type', 'INT');

        $this->assertEquals(120, $response->json('data.value'));
    }

    #[Test]
    public function show_returns_404_for_unknown_key(): void
    {
        $response = $this->getJson('/api/admin/settings/not.exist.key');
        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'SETTING_NOT_FOUND');
    }

    // =========================================================================
    // C. UPSERT — PUT /api/admin/settings/{key}
    // =========================================================================

    #[Test]
    public function upsert_creates_new_setting_returns_201(): void
    {
        $response = $this->putJson('/api/admin/settings/dashboard.daily_session_target', [
            'value' => 120,
            'type' => 'INT',
            'description' => 'Target sesi harian',
            'is_public' => false,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.key', 'dashboard.daily_session_target')
            ->assertJsonPath('data.type', 'INT');

        $this->assertEquals(120, $response->json('data.value'));
        $this->assertDatabaseHas('settings', ['key' => 'dashboard.daily_session_target']);
    }

    #[Test]
    public function upsert_updates_existing_setting_returns_200(): void
    {
        $this->makeSetting(['key' => 'dashboard.daily_session_target', 'value' => 100, 'type' => 'INT']);

        $response = $this->putJson('/api/admin/settings/dashboard.daily_session_target', [
            'value' => 150,
            'type' => 'INT',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.key', 'dashboard.daily_session_target');

        $this->assertEquals(150, $response->json('data.value'));

        // Hanya 1 dokumen untuk key ini
        $this->assertEquals(1, Setting::where('key', 'dashboard.daily_session_target')->count());
    }

    #[Test]
    public function upsert_requires_value(): void
    {
        $response = $this->putJson('/api/admin/settings/some.key', []);
        $this->assertValidationError($response, 'value');
    }

    #[Test]
    public function upsert_rejects_invalid_type(): void
    {
        $response = $this->putJson('/api/admin/settings/some.key', [
            'value' => 'hello',
            'type' => 'INVALID_TYPE',
        ]);
        $this->assertValidationError($response, 'type');
    }

    #[Test]
    public function upsert_rejects_invalid_key_characters(): void
    {
        // Key dengan spasi atau karakter tidak valid → 422 dari validasi key
        $response = $this->putJson('/api/admin/settings/key with spaces', [
            'value' => 'hello',
        ]);
        // Laravel route constraint akan menghasilkan 404 untuk karakter yang tidak match
        // atau 422 jika lolos ke controller (tergantung route constraint)
        $this->assertContains($response->status(), [404, 422]);
    }

    #[Test]
    public function upsert_bool_type_casts_value_correctly(): void
    {
        $response = $this->putJson('/api/admin/settings/system.maintenance_mode', [
            'value' => 'true',
            'type' => 'BOOL',
        ]);

        $response->assertStatus(201);
        $this->assertTrue($response->json('data.value'));
    }

    #[Test]
    public function upsert_string_type_stores_string_value(): void
    {
        $response = $this->putJson('/api/admin/settings/payment.midtrans_env', [
            'value' => 'sandbox',
            'type' => 'STRING',
            'description' => 'Midtrans environment',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.value', 'sandbox')
            ->assertJsonPath('data.description', 'Midtrans environment');
    }

    #[Test]
    public function upsert_default_type_is_string_when_not_provided(): void
    {
        $response = $this->putJson('/api/admin/settings/ui.theme', [
            'value' => 'dark',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'STRING');
    }

    // =========================================================================
    // D. DELETE — DELETE /api/admin/settings/{key}
    // =========================================================================

    #[Test]
    public function delete_removes_setting_successfully(): void
    {
        $this->makeSetting(['key' => 'temp.setting.to.delete']);

        $response = $this->deleteJson('/api/admin/settings/temp.setting.to.delete');
        $response->assertStatus(200)
            ->assertJsonStructure(['message']);

        $this->assertEquals(0, Setting::where('key', 'temp.setting.to.delete')->count());
    }

    #[Test]
    public function delete_returns_404_for_unknown_key(): void
    {
        $response = $this->deleteJson('/api/admin/settings/not.exist.key');
        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'SETTING_NOT_FOUND');
    }

    // =========================================================================
    // E. INT & Value Type Casting
    // =========================================================================

    #[Test]
    public function int_value_is_returned_as_integer_in_response(): void
    {
        $this->makeSetting([
            'key' => 'dashboard.daily_session_target',
            'value' => 120,
            'type' => 'INT',
        ]);

        $response = $this->getJson('/api/admin/settings/dashboard.daily_session_target');
        $response->assertStatus(200);

        $value = $response->json('data.value');
        $this->assertIsInt($value);
        $this->assertEquals(120, $value);
    }

    #[Test]
    public function bool_value_is_returned_as_boolean_in_response(): void
    {
        $this->makeSetting([
            'key' => 'system.maintenance_mode',
            'value' => false,
            'type' => 'BOOL',
        ]);

        $response = $this->getJson('/api/admin/settings/system.maintenance_mode');
        $response->assertStatus(200);

        $value = $response->json('data.value');
        $this->assertIsBool($value);
        $this->assertFalse($value);
    }

    // =========================================================================
    // F. Auth & Authorization
    // =========================================================================

    #[Test]
    public function requires_authentication(): void
    {
        auth()->forgetGuards();

        $response = $this->getJson('/api/admin/settings');
        $response->assertStatus(401);
    }

    #[Test]
    public function rejects_non_admin_user(): void
    {
        auth()->forgetGuards();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/admin/settings');
        $response->assertStatus(403);
    }
}
