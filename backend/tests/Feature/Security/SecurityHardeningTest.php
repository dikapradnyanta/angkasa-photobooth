<?php

namespace Tests\Feature\Security;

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
 * Test Suite: Keamanan data (isolasi sesi, XSS, mass-assignment, price override) — AB-89 / AB-30.
 *
 * Catatan model akses: admin bersifat global (tidak ada kepemilikan kiosk per admin),
 * sehingga batas isolasi yang ada adalah (1) sesi client ↔ sesi client lain via
 * share_token, (2) client ↔ admin, dan (3) filter kiosk_id pada endpoint admin.
 */
#[Group('security')]
class SecurityHardeningTest extends TestCase
{
    use RefreshMongoDatabase;

    // =========================================================================
    // ISOLASI SESI CLIENT
    // =========================================================================

    #[Test]
    public function client_token_only_reads_its_own_session(): void
    {
        Session::factory()->active()->withToken('token-a')->create();
        Session::factory()->active()->withToken('token-b')->create();

        $this->getJson('/api/client/session', ['X-Client-Token' => 'token-a'])
            ->assertStatus(200)
            ->assertJsonPath('data.share_token', 'token-a');

        $this->getJson('/api/client/session', ['X-Client-Token' => 'token-b'])
            ->assertStatus(200)
            ->assertJsonPath('data.share_token', 'token-b');
    }

    #[Test]
    public function client_cannot_modify_decoration_of_another_session(): void
    {
        Session::factory()->active()->withToken('token-a')->create();
        Session::factory()->active()->withToken('token-b')->create();

        $this->patchJson(
            '/api/client/session/decoration',
            ['decoration_data' => ['text' => 'milik A']],
            ['X-Client-Token' => 'token-a']
        )->assertStatus(200);

        $b = Session::where('share_token', 'token-b')->first();
        $this->assertEmpty($b->decoration_data, 'Dekorasi sesi B tidak boleh berubah.');

        $this->getJson('/api/client/session/decoration', ['X-Client-Token' => 'token-b'])
            ->assertStatus(200)
            ->assertJsonPath('data.decoration_data', []);
    }

    #[Test]
    public function client_cannot_override_session_via_client_session_input(): void
    {
        $a = Session::factory()->active()->withToken('token-a')->create();
        $b = Session::factory()->active()->withToken('token-b')->create(['decoration_data' => ['text' => 'rahasia B']]);

        // Mencoba menyisipkan client_session / session_id milik B lewat body & query.
        $this->patchJson(
            '/api/client/session/decoration?session_id='.$b->_id,
            ['decoration_data' => ['text' => 'hack'], 'client_session' => (string) $b->_id, 'session_id' => (string) $b->_id],
            ['X-Client-Token' => 'token-a']
        )->assertStatus(200);

        $this->assertSame('rahasia B', Session::find($b->_id)->decoration_data['text']);
        $this->assertSame('hack', Session::find($a->_id)->decoration_data['text']);
    }

    #[Test]
    public function client_token_cannot_access_admin_endpoints(): void
    {
        Session::factory()->active()->withToken('token-a')->create();

        $this->getJson('/api/admin/sessions', ['X-Client-Token' => 'token-a'])->assertStatus(401);
        $this->getJson('/api/admin/me', ['X-Client-Token' => 'token-a'])->assertStatus(401);
    }

    #[Test]
    public function decoration_ignores_mass_assignment_of_protected_fields(): void
    {
        $session = Session::factory()->active()->withToken('token-a')->create(['amount_idr' => 50000]);

        $this->patchJson('/api/client/session/decoration', [
            'decoration_data' => ['text' => 'ok'],
            'status' => 'DONE',
            'amount_idr' => 0,
            'share_token' => 'token-dibajak',
            'kiosk_id' => 'kiosk-lain',
        ], ['X-Client-Token' => 'token-a'])->assertStatus(200);

        $fresh = Session::find($session->_id);
        $this->assertSame('DECORATING', $fresh->status);
        $this->assertSame(50000, (int) $fresh->amount_idr);
        $this->assertSame('token-a', $fresh->share_token);
        $this->assertSame((string) $session->kiosk_id, (string) $fresh->kiosk_id);
    }

    // =========================================================================
    // FILTER KIOSK (ISOLASI DATA BOOTH DI ENDPOINT ADMIN)
    // =========================================================================

    #[Test]
    public function admin_kiosk_filter_does_not_leak_sessions_of_other_kiosks(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        Session::factory()->count(2)->active()->create(['kiosk_id' => 'kiosk-a']);
        Session::factory()->count(3)->active()->create(['kiosk_id' => 'kiosk-b']);

        $response = $this->getJson('/api/admin/sessions?kiosk_id=kiosk-a')->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('kiosk_id')->unique()->values()->all();
        $this->assertSame(['kiosk-a'], $ids);
    }

    // =========================================================================
    // XSS
    // =========================================================================

    #[Test]
    public function decoration_text_is_sanitized_from_xss(): void
    {
        $session = Session::factory()->active()->withToken('token-xss')->create();

        $this->patchJson('/api/client/session/decoration', [
            'decoration_data' => [
                'text' => '<script>alert("xss")</script>Selamat Ulang Tahun',
                'layers' => [['caption' => '<img src=x onerror=alert(1)>Caption']],
            ],
        ], ['X-Client-Token' => 'token-xss'])
            ->assertStatus(200)
            ->assertJsonPath('data.decoration_data.text', 'Selamat Ulang Tahun')
            ->assertJsonPath('data.decoration_data.layers.0.caption', 'Caption');

        $stored = json_encode(Session::find($session->_id)->decoration_data);
        $this->assertStringNotContainsString('<script', $stored);
        $this->assertStringNotContainsString('onerror', $stored);
    }

    #[Test]
    public function preset_name_is_sanitized_from_xss(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        $this->postJson('/api/admin/presets', [
            'name' => '<script>alert(1)</script>Solo <b>Classic</b>',
            'price_idr' => 35000,
            'duration_sec' => 90,
            'photo_count' => 4,
        ])->assertStatus(201)
            ->assertJsonPath('data.name', 'Solo Classic');

        $this->assertDatabaseMissing('presets', ['name' => '<script>alert(1)</script>Solo <b>Classic</b>']);
    }

    // =========================================================================
    // PRICE OVERRIDE
    // =========================================================================

    #[Test]
    public function admin_cannot_override_session_price_from_request_body(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        $kiosk = Kiosk::factory()->create();
        $preset = Preset::factory()->create(['price_idr' => 35000, 'is_active' => true]);

        $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $kiosk->_id,
            'preset_id' => (string) $preset->_id,
            'amount_idr' => 1,
            'price_idr' => 1,
        ])->assertStatus(201);

        $session = Session::where('preset_id', (string) $preset->_id)->first();
        $this->assertSame(35000, (int) $session->amount_idr);
    }

    #[Test]
    public function session_price_snapshot_is_not_changed_by_later_preset_update(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        $kiosk = Kiosk::factory()->create();
        $preset = Preset::factory()->create(['price_idr' => 35000, 'is_active' => true]);

        $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $kiosk->_id,
            'preset_id' => (string) $preset->_id,
        ])->assertStatus(201);

        $this->putJson('/api/admin/presets/'.$preset->_id, ['price_idr' => 99000])->assertStatus(200);

        $session = Session::where('preset_id', (string) $preset->_id)->first();
        $this->assertSame(35000, (int) $session->amount_idr);
    }
}
