<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Kiosk;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('booth-settings')]
class BoothSettingsUpdateTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function scoped_admin_updates_only_own_booth_settings(): void
    {
        $hardwareInfo = [
            'os' => 'Ubuntu 22.04',
            'app_version' => '1.0.0',
            'screen_timeout_seconds' => 90,
            'camera' => ['status' => 'Optimal'],
        ];
        $otherHardwareInfo = [
            'os' => 'Ubuntu 20.04',
            'screen_timeout_seconds' => 45,
        ];

        $own = Kiosk::factory()->create([
            'name' => 'Kiosk Lama',
            'location' => 'Lobby Lama',
            'hardware_info' => $hardwareInfo,
        ]);
        $other = Kiosk::factory()->create([
            'name' => 'Kiosk Lain',
            'location' => 'Lokasi Lain',
            'hardware_info' => $otherHardwareInfo,
        ]);

        Sanctum::actingAs(AdminUser::factory()->create(['kiosk_id' => (string) $own->_id]));

        $this->putJson('/api/v1/booths/me', [
            'name' => 'Kiosk Baru',
            'location' => 'Atrium Baru',
            'screen_timeout_seconds' => 120,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.booth_name', 'Kiosk Baru')
            ->assertJsonPath('data.location', 'Atrium Baru')
            ->assertJsonPath('data.screen_timeout_seconds', 120)
            ->assertJsonStructure(['data' => ['booth_id', 'hardware' => ['camera', 'printer', 'payment']]]);

        $own->refresh();
        $other->refresh();

        $this->assertSame('Kiosk Baru', $own->name);
        $this->assertSame('Atrium Baru', $own->location);
        $this->assertSame(120, (int) $own->screen_timeout_seconds);
        $this->assertSame($hardwareInfo, $own->hardware_info);

        $this->assertSame('Kiosk Lain', $other->name);
        $this->assertSame('Lokasi Lain', $other->location);
        $this->assertSame($otherHardwareInfo, $other->hardware_info);

        $this->putJson('/api/v1/booths/me', [
            'name' => 'Kiosk Hacked',
            'location' => 'Lokasi Hacked',
            'screen_timeout_seconds' => 600,
            'kiosk_id' => (string) $other->_id,
        ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $other->refresh();
        $this->assertSame('Kiosk Lain', $other->name);
        $this->assertSame($otherHardwareInfo, $other->hardware_info);
    }
}
