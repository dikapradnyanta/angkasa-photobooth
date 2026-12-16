<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Preset;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: scoping preset per booth — AB-79
 *
 * Preset yang dibuat operator dari dashboard milik booth operator tersebut.
 * Preset katalog bersama (kiosk_id null) tetap terlihat di semua booth.
 */
class PresetKioskScopeTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    private Kiosk $kiosk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->kiosk = Kiosk::factory()->create();
        $this->admin = AdminUser::factory()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        Sanctum::actingAs($this->admin);
    }

    #[Test]
    public function created_preset_is_owned_by_the_operator_kiosk(): void
    {
        $response = $this->postJson('/api/admin/presets', [
            'name' => 'Paket Lobby',
            'price_idr' => 35000,
            'duration_sec' => 120,
            'photo_count' => 4,
        ])->assertCreated();

        $this->assertSame((string) $this->kiosk->_id, $response->json('data.kiosk_id'));
    }

    #[Test]
    public function operator_does_not_see_preset_of_another_kiosk(): void
    {
        $otherKiosk = Kiosk::factory()->create();
        Preset::factory()->create([
            'name' => 'Paket Booth Lain',
            'kiosk_id' => (string) $otherKiosk->_id,
        ]);

        $this->getJson('/api/admin/presets')
            ->assertOk()
            ->assertJsonMissing(['name' => 'Paket Booth Lain']);
    }

    #[Test]
    public function operator_cannot_update_preset_of_another_kiosk(): void
    {
        $otherKiosk = Kiosk::factory()->create();
        $preset = Preset::factory()->create([
            'kiosk_id' => (string) $otherKiosk->_id,
        ]);

        $this->putJson('/api/admin/presets/'.$preset->_id, [
            'price_idr' => 99000,
        ])->assertForbidden();

        $this->assertNotSame(99000, $preset->fresh()->price_idr);
    }

    #[Test]
    public function shared_catalog_preset_is_visible_to_every_kiosk(): void
    {
        Preset::factory()->create([
            'name' => 'Paket Katalog',
            'kiosk_id' => null,
        ]);

        $this->getJson('/api/admin/presets')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Paket Katalog']);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Paket Katalog']);
    }

    #[Test]
    public function booth_only_receives_preset_of_its_own_kiosk(): void
    {
        $otherKiosk = Kiosk::factory()->create();
        Preset::factory()->create([
            'name' => 'Paket Booth Lain',
            'kiosk_id' => (string) $otherKiosk->_id,
        ]);
        Preset::factory()->create([
            'name' => 'Paket Booth Sendiri',
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $response = $this->getJson('/api/booth/presets')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Paket Booth Sendiri'));
        $this->assertFalse($names->contains('Paket Booth Lain'));
    }
}
