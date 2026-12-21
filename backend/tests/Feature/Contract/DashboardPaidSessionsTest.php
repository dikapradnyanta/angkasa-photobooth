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
 * Test Suite: "Lunas" = sesi yang pembayarannya PAID.
 *
 * KPI "Total Sesi Foto" dan filter "Lunas" pada daftar sesi memakai
 * payment.status = PAID, bukan status sesi. Sesi berstatus DONE tanpa
 * payment PAID tidak boleh dihitung lunas.
 */
class DashboardPaidSessionsTest extends TestCase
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

    private function createSession(string $status = 'DONE'): Session
    {
        return Session::factory()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'status' => $status,
            'created_at' => now(),
        ]);
    }

    #[Test]
    public function dashboard_counts_only_paid_sessions_as_lunas(): void
    {
        $paid = $this->createSession();
        $unpaid = $this->createSession();

        Payment::factory()->paid()->create([
            'session_id' => (string) $paid->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'amount_idr' => 50000,
            'paid_at' => now(),
        ]);

        $this->getJson('/api/v1/dashboard?range=Harian')
            ->assertOk()
            // 1 sesi lunas (payment PAID)
            ->assertJsonPath('data.summary.today.sessions', 1)
            // 2 sesi dibuat hari ini, lunas atau tidak
            ->assertJsonPath('data.summary.today.total_sessions', 2)
            // Pendapatan hanya dari payment PAID
            ->assertJsonPath('data.summary.today.revenue', 50000);
    }

    #[Test]
    public function dashboard_sessions_is_zero_when_no_payment_is_paid(): void
    {
        $this->createSession();

        $this->getJson('/api/v1/dashboard?range=Harian')
            ->assertOk()
            ->assertJsonPath('data.summary.today.sessions', 0)
            ->assertJsonPath('data.summary.today.total_sessions', 1);
    }

    #[Test]
    public function session_list_filter_lunas_only_returns_sessions_with_paid_payment(): void
    {
        $paid = $this->createSession();
        $this->createSession(); // DONE tanpa payment → bukan lunas

        Payment::factory()->paid()->create([
            'session_id' => (string) $paid->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'paid_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/sessions?status=Lunas')->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertSame((string) $paid->_id, $response->json('data.0._id'));
    }

    #[Test]
    public function session_list_and_recent_sessions_omit_base64_previews(): void
    {
        $dataUrl = 'data:image/jpeg;base64,'.str_repeat('A', 50000);

        $session = Session::factory()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'status' => 'DONE',
            'created_at' => now(),
            'final_image_url' => $dataUrl,
            'photos' => [['url' => $dataUrl, 'thumbnail_url' => $dataUrl]],
        ]);

        $list = $this->getJson('/api/v1/sessions')->assertOk();
        $listContent = $list->getContent();
        $this->assertStringNotContainsString('data:image/jpeg;base64', $listContent);
        $this->assertLessThan(5000, strlen($listContent));
        $this->assertSame((string) $session->_id, $list->json('data.0._id'));
        $this->assertNull($list->json('data.0.preview_image_url'));

        $summary = $this->getJson('/api/v1/dashboard?range=Harian')->assertOk();
        $summaryContent = $summary->getContent();
        $this->assertStringNotContainsString('data:image/jpeg;base64', $summaryContent);
        $this->assertSame((string) $session->_id, $summary->json('data.recent_sessions.0._id'));
    }

    #[Test]
    public function session_row_is_labelled_lunas_only_when_payment_is_paid(): void
    {
        $paid = $this->createSession();
        $unpaid = $this->createSession();

        Payment::factory()->paid()->create([
            'session_id' => (string) $paid->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'paid_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/sessions')->assertOk();

        $labels = collect($response->json('data'))->keyBy('_id');

        $this->assertSame('Lunas', $labels[(string) $paid->_id]['status_label']);
        $this->assertSame('Proses', $labels[(string) $unpaid->_id]['status_label']);
    }
}
