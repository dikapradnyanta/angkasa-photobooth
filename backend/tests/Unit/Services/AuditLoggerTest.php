<?php

namespace Tests\Unit\Services;

use App\Models\AdminUser;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit test AuditLogger — AB-27. Tidak membutuhkan database.
 */
class AuditLoggerTest extends TestCase
{
    #[Test]
    public function diff_only_contains_changed_fields(): void
    {
        $diff = AuditLogger::diff(
            ['name' => 'Solo', 'price_idr' => 35000, 'photo_count' => 4],
            ['name' => 'Solo', 'price_idr' => 45000, 'photo_count' => 4],
        );

        $this->assertSame(['price_idr' => 35000], $diff['before']);
        $this->assertSame(['price_idr' => 45000], $diff['after']);
    }

    #[Test]
    public function diff_for_create_has_empty_before(): void
    {
        $diff = AuditLogger::diff([], ['name' => 'Baru', 'price_idr' => 10000]);

        $this->assertSame([], $diff['before']);
        $this->assertSame(['name' => 'Baru', 'price_idr' => 10000], $diff['after']);
    }

    #[Test]
    public function diff_for_delete_has_empty_after(): void
    {
        $diff = AuditLogger::diff(['name' => 'Lama'], []);

        $this->assertSame(['name' => 'Lama'], $diff['before']);
        $this->assertSame([], $diff['after']);
    }

    #[Test]
    public function diff_is_empty_when_nothing_changed(): void
    {
        $diff = AuditLogger::diff(['a' => 1, 'b' => [1, 2]], ['a' => 1, 'b' => [1, 2]]);

        $this->assertSame(['before' => [], 'after' => []], $diff);
    }

    #[Test]
    public function sensitive_fields_are_redacted_but_change_is_still_visible(): void
    {
        $diff = AuditLogger::diff(
            ['midtrans_payload' => ['a' => 1], 'api_secret' => 'lama'],
            ['midtrans_payload' => ['a' => 2], 'api_secret' => 'baru'],
        );

        $json = json_encode($diff);
        $this->assertStringNotContainsString('lama', $json);
        $this->assertStringNotContainsString('baru', $json);
        $this->assertStringStartsWith('[REDACTED:', $diff['after']['api_secret']);
        $this->assertNotSame($diff['before']['api_secret'], $diff['after']['api_secret']);
    }

    #[Test]
    public function setting_value_is_masked_when_key_is_sensitive(): void
    {
        $masked = AuditLogger::maskSettingValue('payment.midtrans_server_key', ['value' => 'SB-Mid-rahasia', 'type' => 'STRING']);

        $this->assertStringStartsWith('[REDACTED:', $masked['value']);
        $this->assertSame('STRING', $masked['type']);
    }

    #[Test]
    public function setting_value_is_kept_when_key_is_not_sensitive(): void
    {
        $kept = AuditLogger::maskSettingValue('dashboard.daily_session_target', ['value' => 50]);

        $this->assertSame(50, $kept['value']);
    }

    #[Test]
    public function record_returns_null_when_request_has_no_admin(): void
    {
        $request = Request::create('/api/admin/presets', 'POST');

        $this->assertNull(AuditLogger::record($request, 'preset.create', 'Preset', 'x', [], ['name' => 'A']));
    }

    #[Test]
    public function record_returns_null_for_non_admin_user(): void
    {
        $request = Request::create('/api/admin/presets', 'POST');
        $request->setUserResolver(fn () => new class
        {
            public string $email = 'bukan-admin@test.com';
        });

        $this->assertNull(AuditLogger::record($request, 'preset.create', 'Preset', 'x', [], ['name' => 'A']));
    }

    #[Test]
    public function record_skips_update_without_real_change(): void
    {
        $request = Request::create('/api/admin/presets/x', 'PUT');
        $request->setUserResolver(fn () => AdminUser::factory()->make());

        $this->assertNull(AuditLogger::record(
            $request, 'preset.update', 'Preset', 'x',
            ['name' => 'Sama'], ['name' => 'Sama'],
        ));
    }
}
