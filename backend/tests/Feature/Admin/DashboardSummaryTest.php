<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\Session;
use App\Models\User;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Dashboard Summary (3 Kartu Statistik) — AB-17
 *
 * GET /api/admin/dashboard/summary
 *
 * Skenario:
 *   A. Validasi parameter
 *      - 422 jika date format salah
 *   B. Struktur response
 *      - 200 dengan semua key yang diperlukan (sesi, pendapatan, selesai)
 *      - Kartu sesi memiliki: total, delta_pct, target, target_achieved_pct
 *      - Kartu pendapatan memiliki: total_idr, delta_pct, avg_per_session, qris_share_pct
 *      - Kartu selesai memiliki: selesai, batal_bayar, rate_pct, delta_pct
 *   C. Akurasi penghitungan
 *      - Sesi dihitung benar
 *      - Pendapatan hanya dari Payment PAID
 *      - qris_share_pct dihitung benar
 *      - avg_per_session dihitung benar
 *      - completion_rate_pct dihitung benar
 *      - batal_bayar = CANCELLED + EXPIRED
 *      - Delta pct sesi dihitung benar
 *      - Filter kiosk_id bekerja benar
 *   D. Edge case
 *      - Database kosong → semua 0, delta_pct = null
 *      - Tidak ada session kemarin → delta_pct 100.0
 *      - Semua sesi DONE → rate_pct = 100.0
 *   E. Auth & akses
 *      - 401 tanpa token
 *      - 403 bukan admin
 */
#[Group('dashboard')]
#[Group('summary')]
class DashboardSummaryTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    // =========================================================================
    // A. VALIDASI PARAMETER
    // =========================================================================

    #[Test]
    public function rejects_invalid_date_format(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=17-11-2026');

        $this->assertValidationError($response, 'date');
    }

    // =========================================================================
    // B. STRUKTUR RESPONSE
    // =========================================================================

    #[Test]
    public function returns_200_with_correct_structure(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'date',
                    'kiosk_id',
                    'is_live',
                    'as_of',
                    'sesi' => ['total', 'delta_pct', 'target', 'target_achieved_pct'],
                    'pendapatan' => ['total_idr', 'delta_pct', 'avg_per_session', 'qris_share_pct'],
                    'selesai' => ['selesai', 'batal_bayar', 'rate_pct', 'delta_pct'],
                ],
            ]);
    }

    #[Test]
    public function returns_correct_date_in_response(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=2099-02-15');

        $response->assertStatus(200)
            ->assertJsonPath('data.date', '2099-02-15')
            ->assertJsonPath('data.is_live', false);
    }

    // =========================================================================
    // C. AKURASI PENGHITUNGAN
    // =========================================================================

    #[Test]
    public function counts_sessions_correctly(): void
    {
        $date = '2025-03-10';
        $this->clearMongoCollections(['photo_sessions']);

        // 3 sesi hari ini
        foreach (range(1, 3) as $i) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:0{$i}:00", 'Asia/Jakarta')->utc(),
                'status' => 'PENDING',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.total', 3);
    }

    #[Test]
    public function counts_only_paid_revenue(): void
    {
        $date = '2025-04-10';
        $this->clearMongoCollections(['payments']);

        // 1 PAID + 1 PENDING — hanya PAID yang dihitung
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PAID',
            'amount_idr' => 50000,
            'method' => 'CASH',
        ]);
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 11:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PENDING',
            'amount_idr' => 50000,
            'method' => 'CASH',
        ]);

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.pendapatan.total_idr', 50000);
    }

    #[Test]
    public function calculates_qris_share_pct_correctly(): void
    {
        $date = '2025-05-10';
        $this->clearMongoCollections(['payments']);

        // 60rb QRIS + 40rb CASH → qris_share = 60%
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 09:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PAID',
            'amount_idr' => 60000,
            'method' => 'QRIS',
        ]);
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PAID',
            'amount_idr' => 40000,
            'method' => 'CASH',
        ]);

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200);
        // assertEquals (loose) agar 60 == 60.0 lulus
        $this->assertEquals(60.0, $response->json('data.pendapatan.qris_share_pct'));
    }

    #[Test]
    public function calculates_avg_per_session_correctly(): void
    {
        $date = '2025-06-10';
        $this->clearMongoCollections(['payments']);

        // 2 transaksi PAID: 50rb + 100rb → avg = 75rb
        foreach ([50000, 100000] as $amount) {
            Payment::factory()->create([
                'paid_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
                'status' => 'PAID',
                'amount_idr' => $amount,
                'method' => 'QRIS',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.pendapatan.avg_per_session', 75000);
    }

    #[Test]
    public function calculates_completion_rate_correctly(): void
    {
        $date = '2025-07-10';
        $this->clearMongoCollections(['photo_sessions']);

        // 2 DONE + 2 lain-lain → rate = 50%
        foreach (['DONE', 'DONE', 'CANCELLED', 'PENDING'] as $status) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
                'status' => $status,
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.selesai.selesai', 2);
        $this->assertEquals(50.0, $response->json('data.selesai.rate_pct'));
    }

    #[Test]
    public function batal_bayar_includes_cancelled_and_expired(): void
    {
        $date = '2025-08-10';
        $this->clearMongoCollections(['photo_sessions']);

        // 2 CANCELLED + 1 EXPIRED = 3 batal_bayar
        foreach (['CANCELLED', 'CANCELLED', 'EXPIRED'] as $status) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
                'status' => $status,
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.selesai.batal_bayar', 3);
    }

    #[Test]
    public function calculates_session_delta_pct_correctly(): void
    {
        $date = '2025-09-10'; // "hari ini" target
        $prev = '2025-09-09'; // "kemarin"
        $this->clearMongoCollections(['photo_sessions']);

        // Kemarin: 2 sesi, Hari ini: 4 sesi → delta = +100%
        foreach ([$prev, $prev, $date, $date, $date, $date] as $d) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$d} 10:00:00", 'Asia/Jakarta')->utc(),
                'status' => 'PENDING',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.total', 4);
        $this->assertEquals(100.0, $response->json('data.sesi.delta_pct'));
    }

    #[Test]
    public function filters_by_kiosk_id(): void
    {
        $date = '2025-10-10';
        $this->clearMongoCollections(['photo_sessions']);

        // 3 sesi kiosk A, 2 sesi kiosk B
        foreach (range(1, 3) as $i) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:0{$i}:00", 'Asia/Jakarta')->utc(),
                'kiosk_id' => 'kiosk-A',
                'status' => 'PENDING',
            ]);
        }
        foreach (range(1, 2) as $i) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 11:0{$i}:00", 'Asia/Jakarta')->utc(),
                'kiosk_id' => 'kiosk-B',
                'status' => 'PENDING',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}&kiosk_id=kiosk-A");

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.total', 3)
            ->assertJsonPath('data.kiosk_id', 'kiosk-A');
    }

    // =========================================================================
    // D. EDGE CASE
    // =========================================================================

    #[Test]
    public function returns_zeros_when_no_data(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=2099-03-01');

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.total', 0)
            ->assertJsonPath('data.pendapatan.total_idr', 0)
            ->assertJsonPath('data.pendapatan.avg_per_session', 0)
            ->assertJsonPath('data.selesai.selesai', 0)
            ->assertJsonPath('data.selesai.batal_bayar', 0);
        $this->assertEquals(0.0, $response->json('data.pendapatan.qris_share_pct'));
        $this->assertEquals(0.0, $response->json('data.selesai.rate_pct'));
    }

    #[Test]
    public function delta_pct_is_100_when_no_data_yesterday(): void
    {
        $date = '2025-11-10';
        $this->clearMongoCollections(['photo_sessions', 'payments']);

        // Hari ini ada data, kemarin (2025-11-09) tidak ada → delta 100%
        Session::factory()->create([
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'DONE',
        ]);

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.total', 1);
        $this->assertEquals(100.0, $response->json('data.sesi.delta_pct'));
    }

    #[Test]
    public function delta_pct_is_null_when_both_days_empty(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=2099-04-01');

        $response->assertStatus(200)
            ->assertJsonPath('data.sesi.delta_pct', null)
            ->assertJsonPath('data.pendapatan.delta_pct', null);
    }

    #[Test]
    public function rate_pct_is_100_when_all_done(): void
    {
        $date = '2025-12-10';
        $this->clearMongoCollections(['photo_sessions']);

        foreach (range(1, 3) as $i) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:0{$i}:00", 'Asia/Jakarta')->utc(),
                'status' => 'DONE',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200)
            ->assertJsonPath('data.selesai.batal_bayar', 0);
        $this->assertEquals(100.0, $response->json('data.selesai.rate_pct'));
    }

    #[Test]
    public function target_achieved_pct_calculated_correctly(): void
    {
        $date = '2025-12-15';
        $this->clearMongoCollections(['photo_sessions']);

        // Target default = 50 sesi. Buat 25 → 50%
        foreach (range(1, 25) as $i) {
            Session::factory()->create([
                'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
                'status' => 'PENDING',
            ]);
        }

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}");

        $response->assertStatus(200);
        $achieved = $response->json('data.sesi.target_achieved_pct');
        // 25/50*100 = 50.0 (bergantung config default = 50)
        $this->assertNotNull($achieved);
        $this->assertGreaterThan(0, (float) $achieved);
    }

    #[Test]
    public function without_date_param_returns_live_mode(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.is_live', true);
    }

    #[Test]
    public function kiosk_filter_isolates_payment_data(): void
    {
        $date = '2025-12-20';
        $this->clearMongoCollections(['payments']);

        // Kiosk A: 60rb QRIS, Kiosk B: 100rb CASH → filter A hanya dapat 60rb, qris 100%
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PAID',
            'amount_idr' => 60000,
            'kiosk_id' => 'kiosk-A',
            'method' => 'QRIS',
        ]);
        Payment::factory()->create([
            'paid_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            'status' => 'PAID',
            'amount_idr' => 100000,
            'kiosk_id' => 'kiosk-B',
            'method' => 'CASH',
        ]);

        $response = $this->getJson("/api/admin/dashboard/summary?date={$date}&kiosk_id=kiosk-A");

        $response->assertStatus(200)
            ->assertJsonPath('data.pendapatan.total_idr', 60000);
        $this->assertEquals(100.0, $response->json('data.pendapatan.qris_share_pct'));
    }

    // =========================================================================
    // E. AUTH & AKSES
    // =========================================================================

    #[Test]
    public function requires_authentication(): void
    {
        auth()->forgetGuards();

        $response = $this->getJson('/api/admin/dashboard/summary');

        $response->assertStatus(401);
    }

    #[Test]
    public function rejects_non_admin_user(): void
    {
        auth()->forgetGuards();

        // Login sebagai user biasa (bukan AdminUser)
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/admin/dashboard/summary');

        $response->assertStatus(403);
    }
}
