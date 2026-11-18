<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Tren Sesi & Pendapatan Dashboard — AB-18
 *
 * GET /api/admin/dashboard/trend
 *
 * Skenario:
 *   A. Validasi parameter
 *      - 422 jika granularity tidak diisi atau tidak valid
 *      - 422 jika date_to sebelum date_from
 *   B. Struktur response
 *      - 200 dengan granularity daily | weekly | monthly
 *      - Memiliki key: granularity, date_from, date_to, time_series, peak_hours
 *   C. Time-series akurasi
 *      - Sesi & pendapatan dihitung benar per periode
 *      - Hanya sesi dalam rentang tanggal yang dihitung
 *      - Pendapatan hanya dari Payment PAID
 *      - Semua periode tampil (tidak ada gap), nilai 0 jika kosong
 *   D. Peak hours akurasi
 *      - 24 titik data (jam 0–23) selalu ada
 *      - Jam puncak dihitung benar sesuai timezone WIB
 *   E. Filter kiosk_id
 *      - Hanya data kiosk yang diminta yang masuk
 *   F. Auth & akses
 *      - 401 tanpa token
 *      - 403 jika bukan admin
 */
#[Group('dashboard')]
#[Group('trend')]
class DashboardTrendTest extends TestCase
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
    public function rejects_missing_granularity(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend');

        $this->assertValidationError($response, 'granularity');
    }

    #[Test]
    public function rejects_invalid_granularity(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=hourly');

        $this->assertValidationError($response, 'granularity');
    }

    #[Test]
    public function rejects_invalid_date_format(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=daily&date_from=17-11-2026');

        $this->assertValidationError($response, 'date_from');
    }

    #[Test]
    public function rejects_date_to_before_date_from(): void
    {
        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2026-11-10&date_to=2026-11-01'
        );

        $this->assertValidationError($response, 'date_to');
    }

    // =========================================================================
    // B. STRUKTUR RESPONSE
    // =========================================================================

    #[Test]
    public function returns_correct_structure_for_daily(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=daily');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'granularity',
                    'date_from',
                    'date_to',
                    'kiosk_id',
                    'time_series' => [
                        '*' => ['period', 'sessions', 'completed', 'revenue_idr'],
                    ],
                    'peak_hours' => [
                        '*' => ['hour', 'sessions'],
                    ],
                ],
            ]);
    }

    #[Test]
    public function returns_correct_structure_for_weekly(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=weekly');

        $response->assertStatus(200)
            ->assertJsonPath('data.granularity', 'weekly')
            ->assertJsonStructure(['data' => ['time_series', 'peak_hours']]);
    }

    #[Test]
    public function returns_correct_structure_for_monthly(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=monthly');

        $response->assertStatus(200)
            ->assertJsonPath('data.granularity', 'monthly')
            ->assertJsonStructure(['data' => ['time_series', 'peak_hours']]);
    }

    #[Test]
    public function peak_hours_always_has_24_entries(): void
    {
        $response = $this->getJson('/api/admin/dashboard/trend?granularity=daily');

        $response->assertStatus(200);
        $peakHours = $response->json('data.peak_hours');

        $this->assertCount(24, $peakHours);

        // Pastikan semua jam 0-23 ada
        $hours = collect($peakHours)->pluck('hour')->all();
        $this->assertEquals(range(0, 23), $hours);
    }

    // =========================================================================
    // C. TIME-SERIES AKURASI
    // =========================================================================

    #[Test]
    public function counts_sessions_correctly_per_day(): void
    {
        // Buat 3 sesi pada tanggal berbeda dalam rentang — gunakan tahun 2025 agar tidak tumpang tindih test lain
        Session::factory()->create(['created_at' => Carbon::parse('2025-03-10 10:00:00', 'UTC')]);
        Session::factory()->create(['created_at' => Carbon::parse('2025-03-10 14:00:00', 'UTC')]);
        Session::factory()->create(['created_at' => Carbon::parse('2025-03-11 09:00:00', 'UTC')]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-03-10&date_to=2025-03-11'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        // Konversi UTC ke WIB (+7): jam 10 UTC = jam 17 WIB, masih hari yang sama
        $this->assertEquals(2, $timeSeries->get('2025-03-10')['sessions']);
        $this->assertEquals(1, $timeSeries->get('2025-03-11')['sessions']);
    }

    #[Test]
    public function counts_completed_sessions_separately(): void
    {
        Session::factory()->done()->create([
            'created_at' => Carbon::parse('2025-04-10 08:00:00', 'UTC'),
        ]);
        Session::factory()->create([
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse('2025-04-10 09:00:00', 'UTC'),
        ]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-04-10&date_to=2025-04-10'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        $day = $timeSeries->get('2025-04-10');
        $this->assertEquals(2, $day['sessions']);
        $this->assertEquals(1, $day['completed']);
    }

    #[Test]
    public function revenue_counts_only_paid_payments(): void
    {
        // PAID: masuk ke pendapatan
        Payment::factory()->paid()->create([
            'amount_idr' => 50000,
            'paid_at' => Carbon::parse('2025-05-10 10:00:00', 'UTC'),
        ]);
        Payment::factory()->paid()->create([
            'amount_idr' => 35000,
            'paid_at' => Carbon::parse('2025-05-10 12:00:00', 'UTC'),
        ]);
        // PENDING: tidak masuk
        Payment::factory()->create([
            'amount_idr' => 100000,
        ]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-05-10&date_to=2025-05-10'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        $this->assertEquals(85000, $timeSeries->get('2025-05-10')['revenue_idr']);
    }

    #[Test]
    public function excludes_sessions_outside_date_range(): void
    {
        // Dalam range
        Session::factory()->create(['created_at' => Carbon::parse('2025-06-10 10:00:00', 'UTC')]);
        // Di luar range (sehari sebelum)
        Session::factory()->create(['created_at' => Carbon::parse('2025-06-09 10:00:00', 'UTC')]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-06-10&date_to=2025-06-11'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        $this->assertEquals(1, $timeSeries->get('2025-06-10')['sessions']);
    }

    #[Test]
    public function fills_zero_for_periods_with_no_data(): void
    {
        // Hanya ada data di 2025-07-10, tapi kita minta rentang 10–12
        Session::factory()->create(['created_at' => Carbon::parse('2025-07-10 10:00:00', 'UTC')]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-07-10&date_to=2025-07-12'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        // Semua 3 periode harus ada
        $this->assertCount(3, $timeSeries);
        $this->assertEquals(1, $timeSeries->get('2025-07-10')['sessions']);
        $this->assertEquals(0, $timeSeries->get('2025-07-11')['sessions']);
        $this->assertEquals(0, $timeSeries->get('2025-07-12')['sessions']);
    }

    #[Test]
    public function groups_correctly_for_monthly_granularity(): void
    {
        Session::factory()->create(['created_at' => Carbon::parse('2025-08-05 10:00:00', 'UTC')]);
        Session::factory()->create(['created_at' => Carbon::parse('2025-08-20 10:00:00', 'UTC')]);
        Session::factory()->create(['created_at' => Carbon::parse('2025-09-01 10:00:00', 'UTC')]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=monthly&date_from=2025-08-01&date_to=2025-09-30'
        );

        $response->assertStatus(200);
        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');

        $this->assertEquals(2, $timeSeries->get('2025-08')['sessions']);
        $this->assertEquals(1, $timeSeries->get('2025-09')['sessions']);
    }

    // =========================================================================
    // D. PEAK HOURS AKURASI
    // =========================================================================

    #[Test]
    public function peak_hours_counts_sessions_per_hour(): void
    {
        // Jam 10 UTC = jam 17 WIB — gunakan tanggal unik 2025-10-xx
        Session::factory()->create(['created_at' => Carbon::parse('2025-10-10 10:00:00', 'UTC')]);
        Session::factory()->create(['created_at' => Carbon::parse('2025-10-10 10:30:00', 'UTC')]);
        // Jam 03 UTC = jam 10 WIB
        Session::factory()->create(['created_at' => Carbon::parse('2025-10-10 03:00:00', 'UTC')]);

        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2025-10-10&date_to=2025-10-10'
        );

        $response->assertStatus(200);
        $peakHours = collect($response->json('data.peak_hours'))->keyBy('hour');

        // Jam 17 WIB: 2 sesi
        $this->assertEquals(2, $peakHours->get(17)['sessions']);
        // Jam 10 WIB: 1 sesi
        $this->assertEquals(1, $peakHours->get(10)['sessions']);
        // Jam lain: 0
        $this->assertEquals(0, $peakHours->get(0)['sessions']);
    }

    #[Test]
    public function peak_hours_returns_zero_for_all_hours_when_no_data(): void
    {
        // Gunakan tanggal di masa depan yang pasti kosong
        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2099-06-01&date_to=2099-06-01'
        );

        $response->assertStatus(200);
        $peakHours = $response->json('data.peak_hours');

        foreach ($peakHours as $entry) {
            $this->assertEquals(0, $entry['sessions'], "Jam {$entry['hour']} harus 0 jika tidak ada data");
        }
    }

    // =========================================================================
    // E. FILTER KIOSK_ID
    // =========================================================================

    #[Test]
    public function filters_by_kiosk_id(): void
    {
        $kioskA = 'kiosk-aaa';
        $kioskB = 'kiosk-bbb';

        Session::factory()->create([
            'kiosk_id' => $kioskA,
            'created_at' => Carbon::parse('2025-11-10 08:00:00', 'UTC'),
        ]);
        Session::factory()->create([
            'kiosk_id' => $kioskA,
            'created_at' => Carbon::parse('2025-11-10 09:00:00', 'UTC'),
        ]);
        Session::factory()->create([
            'kiosk_id' => $kioskB,
            'created_at' => Carbon::parse('2025-11-10 10:00:00', 'UTC'),
        ]);

        $response = $this->getJson(
            "/api/admin/dashboard/trend?granularity=daily&date_from=2025-11-10&date_to=2025-11-10&kiosk_id={$kioskA}"
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.kiosk_id', $kioskA);

        $timeSeries = collect($response->json('data.time_series'))->keyBy('period');
        // Hanya 2 sesi kiosk A
        $this->assertEquals(2, $timeSeries->get('2025-11-10')['sessions']);
    }

    #[Test]
    public function kiosk_filter_also_applies_to_peak_hours(): void
    {
        $kioskA = 'kiosk-ccc';
        $kioskB = 'kiosk-ddd';

        // Jam 10 UTC = jam 17 WIB
        Session::factory()->create([
            'kiosk_id' => $kioskA,
            'created_at' => Carbon::parse('2025-12-10 10:00:00', 'UTC'),
        ]);
        Session::factory()->create([
            'kiosk_id' => $kioskB,
            'created_at' => Carbon::parse('2025-12-10 10:00:00', 'UTC'),
        ]);

        $response = $this->getJson(
            "/api/admin/dashboard/trend?granularity=daily&date_from=2025-12-10&date_to=2025-12-10&kiosk_id={$kioskA}"
        );

        $peakHours = collect($response->json('data.peak_hours'))->keyBy('hour');
        // Hanya 1 sesi (kiosk A) di jam 17 WIB
        $this->assertEquals(1, $peakHours->get(17)['sessions']);
    }

    // =========================================================================
    // F. AUTH & AKSES
    // =========================================================================

    #[Test]
    public function requires_authentication(): void
    {
        // Flush Sanctum auth — simulasi request tanpa token
        auth()->forgetGuards();

        $response = $this->getJson('/api/admin/dashboard/trend?granularity=daily');

        // Tanpa aktif auth → 401 Unauthenticated
        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function returns_200_for_empty_database(): void
    {
        // Pastikan tidak ada data sesi/payment dalam rentang hari ini
        $response = $this->getJson(
            '/api/admin/dashboard/trend?granularity=daily&date_from=2099-01-01&date_to=2099-01-07'
        );

        $response->assertStatus(200);
        $timeSeries = $response->json('data.time_series');
        $this->assertIsArray($timeSeries);
        // Semua periode berisi 0 (jauh di masa depan, tidak ada data)
        foreach ($timeSeries as $entry) {
            $this->assertEquals(0, $entry['sessions'], "Period {$entry['period']} harus 0");
            $this->assertEquals(0, $entry['revenue_idr'], "Revenue period {$entry['period']} harus 0");
        }
    }
}
