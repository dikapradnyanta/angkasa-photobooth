<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Preset;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Audit log perubahan preset, harga, setting — AB-27.
 */
#[Group('audit')]
class AuditLogTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    // ── Preset ───────────────────────────────────────────────────────────────

    #[Test]
    public function creating_a_preset_writes_an_audit_log_with_actor(): void
    {
        $this->postJson('/api/admin/presets', [
            'name' => 'Solo Classic',
            'price_idr' => 35000,
            'duration_sec' => 90,
            'photo_count' => 4,
        ])->assertStatus(201);

        $log = AuditLog::forAction('preset.create')->first();

        $this->assertNotNull($log);
        $this->assertSame((string) $this->admin->_id, $log->admin_user_id);
        $this->assertSame($this->admin->email, $log->admin_email);
        $this->assertSame('Preset', $log->resource_type);
        $this->assertSame((string) Preset::first()->_id, $log->resource_id);
        $this->assertSame([], $log->changes['before']);
        $this->assertSame(35000, $log->changes['after']['price_idr']);
        $this->assertArrayHasKey('ip', $log->meta);
    }

    #[Test]
    public function updating_a_preset_records_only_the_changed_fields(): void
    {
        $preset = Preset::factory()->create(['name' => 'Lama', 'price_idr' => 30000, 'photo_count' => 4]);

        $this->putJson('/api/admin/presets/'.$preset->_id, ['name' => 'Baru'])->assertStatus(200);

        $log = AuditLog::forAction('preset.update')->first();

        $this->assertSame(['name' => 'Lama'], $log->changes['before']);
        $this->assertSame(['name' => 'Baru'], $log->changes['after']);
    }

    #[Test]
    public function changing_the_price_writes_a_dedicated_price_change_log(): void
    {
        $preset = Preset::factory()->create(['price_idr' => 30000]);

        $this->putJson('/api/admin/presets/'.$preset->_id, ['price_idr' => 45000])->assertStatus(200);

        $log = AuditLog::forAction('preset.price_change')->first();

        $this->assertNotNull($log);
        $this->assertSame(['price_idr' => 30000], $log->changes['before']);
        $this->assertSame(['price_idr' => 45000], $log->changes['after']);
        $this->assertSame((string) $preset->_id, $log->resource_id);
    }

    #[Test]
    public function update_without_real_change_does_not_write_a_log(): void
    {
        $preset = Preset::factory()->create(['name' => 'Sama']);

        $this->putJson('/api/admin/presets/'.$preset->_id, ['name' => 'Sama'])->assertStatus(200);

        $this->assertSame(0, AuditLog::forAction('preset.update')->count());
        $this->assertSame(0, AuditLog::forAction('preset.price_change')->count());
    }

    #[Test]
    public function deleting_a_preset_records_the_last_state(): void
    {
        $preset = Preset::factory()->create(['name' => 'Akan Dihapus', 'price_idr' => 20000]);

        $this->deleteJson('/api/admin/presets/'.$preset->_id)->assertStatus(204);

        $log = AuditLog::forAction('preset.delete')->first();

        $this->assertSame('Akan Dihapus', $log->changes['before']['name']);
        $this->assertSame([], $log->changes['after']);
    }

    #[Test]
    public function duplicating_a_preset_writes_a_log_pointing_to_the_source(): void
    {
        $preset = Preset::factory()->create();

        $this->postJson('/api/admin/presets/'.$preset->_id.'/duplicate')->assertStatus(201);

        $log = AuditLog::forAction('preset.duplicate')->first();

        $this->assertSame((string) $preset->_id, $log->changes['after']['duplicated_from']);
    }

    #[Test]
    public function failed_validation_does_not_write_a_log(): void
    {
        $this->postJson('/api/admin/presets', ['name' => ''])->assertStatus(422);

        $this->assertSame(0, AuditLog::count());
    }

    // ── Setting ──────────────────────────────────────────────────────────────

    #[Test]
    public function setting_create_and_update_are_logged_with_diff(): void
    {
        $this->putJson('/api/admin/settings/dashboard.daily_session_target', ['value' => 50, 'type' => 'INT'])
            ->assertStatus(201);
        $this->putJson('/api/admin/settings/dashboard.daily_session_target', ['value' => 80, 'type' => 'INT'])
            ->assertStatus(200);

        $created = AuditLog::forAction('setting.create')->first();
        $updated = AuditLog::forAction('setting.update')->first();

        $this->assertSame('Setting', $created->resource_type);
        $this->assertSame('dashboard.daily_session_target', $created->resource_id);
        $this->assertSame(50, (int) $updated->changes['before']['value']);
        $this->assertSame(80, (int) $updated->changes['after']['value']);
    }

    #[Test]
    public function sensitive_setting_values_are_never_stored_in_the_audit_log(): void
    {
        $this->putJson('/api/admin/settings/payment.midtrans_server_key', ['value' => 'SB-Mid-super-rahasia'])
            ->assertStatus(201);
        $this->putJson('/api/admin/settings/payment.midtrans_server_key', ['value' => 'SB-Mid-rahasia-baru'])
            ->assertStatus(200);

        $dump = json_encode(AuditLog::all()->toArray());

        $this->assertStringNotContainsString('super-rahasia', $dump);
        $this->assertStringNotContainsString('rahasia-baru', $dump);
        $this->assertStringContainsString('[REDACTED:', $dump);
    }

    #[Test]
    public function deleting_a_setting_is_logged(): void
    {
        $this->putJson('/api/admin/settings/system.maintenance_mode', ['value' => true, 'type' => 'BOOL'])->assertStatus(201);
        $this->deleteJson('/api/admin/settings/system.maintenance_mode')->assertStatus(200);

        $log = AuditLog::forAction('setting.delete')->first();

        $this->assertSame('system.maintenance_mode', $log->resource_id);
        $this->assertSame([], $log->changes['after']);
    }

    // ── Pembayaran ───────────────────────────────────────────────────────────

    #[Test]
    public function audit_log_collection_never_contains_raw_payment_payload(): void
    {
        $this->postJson('/api/admin/presets', [
            'name' => 'Solo', 'price_idr' => 35000, 'duration_sec' => 90, 'photo_count' => 4,
        ])->assertStatus(201);

        $dump = json_encode(AuditLog::all()->toArray());

        $this->assertStringNotContainsString('midtrans_payload', $dump);
        $this->assertStringNotContainsString('signature_key', $dump);
    }
}
