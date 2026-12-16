<?php

namespace Tests\Feature\Booth;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: pemulihan bilik yang macet — AB-79
 *
 * Skenario:
 * A. Sesi EXPIRED tidak lagi menahan kiosk (bulk update versi lama
 *    tidak mengisi booth_released_at sehingga KIOSK_BUSY selamanya).
 * B. GET /api/booth/sessions/current — kiosk bisa melanjutkan sesi tertinggal
 *    dan token handoff yang kedaluwarsa diganti.
 * C. POST /api/booth/sessions/{id}/release dengan force=true — melepas bilik
 *    tanpa QR discan, sesi dibatalkan, pembayaran menggantung jadi FAILED.
 * D. Command sessions:expire-stale mengisi booth_released_at.
 * E. Dashboard (admin) bisa melepas bilik untuk sesi yang belum dibayar.
 */
class SessionStuckRecoveryTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    private Kiosk $kiosk;

    private Preset $preset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        $this->kiosk = Kiosk::factory()->create();
        $this->preset = Preset::factory()->create(['price_idr' => 35000]);

        $this->admin->update(['kiosk_id' => (string) $this->kiosk->_id]);
    }

    private function actAsBooth(): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);
    }

    #[Test]
    public function expired_session_does_not_block_new_session(): void
    {
        Session::factory()->expired()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now()->subMinutes(30),
            'booth_released_at' => null,
        ]);

        $this->actAsBooth();

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $this->preset->_id,
        ])->assertCreated();
    }

    #[Test]
    public function current_session_returns_pending_session_for_kiosk(): void
    {
        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
        ]);

        $this->actAsBooth();

        $this->getJson('/api/booth/sessions/current')
            ->assertOk()
            ->assertJsonPath('data.id', (string) $session->_id)
            ->assertJsonPath('data.share_token', $session->share_token)
            ->assertJsonPath('data.status', 'ACTIVE');
    }

    #[Test]
    public function current_session_returns_null_when_kiosk_is_idle(): void
    {
        $this->actAsBooth();

        $this->getJson('/api/booth/sessions/current')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    #[Test]
    public function current_session_rotates_expired_handoff_token(): void
    {
        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'handoff_expires_at' => now()->subMinute(),
        ]);

        $oldToken = $session->handoff_token;

        $this->actAsBooth();

        $this->getJson('/api/booth/sessions/current')->assertOk();

        $session->refresh();
        $this->assertNotSame($oldToken, $session->handoff_token);
        $this->assertTrue($session->handoff_expires_at->isFuture());
    }

    #[Test]
    public function booth_release_with_force_cancels_session_and_frees_kiosk(): void
    {
        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'handoff_used_at' => null,
        ]);

        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'status' => 'PENDING',
        ]);

        $this->actAsBooth();

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', ['force' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');

        $session->refresh();
        $this->assertSame('CANCELLED', $session->status);
        $this->assertNotNull($session->booth_released_at);
        $this->assertSame('FAILED', Payment::forSession((string) $session->_id)->first()->status);

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $this->preset->_id,
        ])->assertCreated();
    }

    #[Test]
    public function expire_stale_command_releases_the_booth(): void
    {
        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'started_at' => now()->subMinutes(30),
        ]);

        $this->artisan('sessions:expire-stale')->assertSuccessful();

        $session->refresh();
        $this->assertSame('EXPIRED', $session->status);
        $this->assertNotNull($session->booth_released_at);
    }

    #[Test]
    public function admin_force_release_cancels_unpaid_session(): void
    {
        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'handoff_used_at' => null,
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/admin/sessions/'.$session->_id.'/force-release', [
            'reason' => 'Sesi tertinggal, bilik macet',
        ])->assertOk();

        $session->refresh();
        $this->assertSame('CANCELLED', $session->status);
        $this->assertNotNull($session->booth_released_at);
    }
}
