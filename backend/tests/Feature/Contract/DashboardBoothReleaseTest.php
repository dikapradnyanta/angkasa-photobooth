<?php

namespace Tests\Feature\Contract;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Session;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: dashboard bisa melepas bilik yang macet — AB-79
 *
 * Sesi yang masih menahan bilik (booth_release_pending_at terisi,
 * booth_released_at kosong) ditandai `booth_held` agar operator dashboard
 * bisa melepasnya paksa dari halaman riwayat.
 */
class DashboardBoothReleaseTest extends TestCase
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
    public function session_list_marks_session_that_still_holds_the_booth(): void
    {
        Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'booth_released_at' => null,
        ]);

        $this->getJson('/api/v1/sessions')
            ->assertOk()
            ->assertJsonPath('data.0.booth_held', true);
    }

    #[Test]
    public function session_list_does_not_mark_released_session_as_holding(): void
    {
        Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'booth_released_at' => now(),
        ]);

        $this->getJson('/api/v1/sessions')
            ->assertOk()
            ->assertJsonPath('data.0.booth_held', false);
    }

    #[Test]
    public function session_detail_reports_booth_held(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'booth_released_at' => null,
        ]);

        $this->getJson('/api/v1/sessions/'.$session->_id)
            ->assertOk()
            ->assertJsonPath('data.booth_held', true);
    }

    #[Test]
    public function paid_session_can_be_force_released_from_dashboard(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'booth_released_at' => null,
        ]);
        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'status' => 'PAID',
        ]);

        $this->postJson('/api/admin/sessions/'.$session->_id.'/force-release', [
            'reason' => 'Sesi macet, dibersihkan dari dashboard',
        ])->assertOk();

        $this->assertNotNull($session->fresh()->booth_released_at);
    }
}
