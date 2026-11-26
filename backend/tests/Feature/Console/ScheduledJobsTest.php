<?php

namespace Tests\Feature\Console;

use App\Models\DailyStat;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Support\Facades\Log;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('scheduled-jobs')]
#[Group('ab26')]
class ScheduledJobsTest extends TestCase
{
    use RefreshMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats', 'admin_users']);
    }

    // =========================================================================
    // Helper
    // =========================================================================

    private function makeSession(array $overrides = []): Session
    {
        // Pisahkan field timestamp agar tidak di-override Eloquent saat create()
        $customCreatedAt = $overrides['created_at'] ?? null;
        $customStartedAt = $overrides['started_at'] ?? null;
        unset($overrides['created_at'], $overrides['started_at']);

        $data = array_merge([
            'kiosk_id' => 'kiosk-job-test',
            'preset_id' => 'preset-job-test',
            'status' => 'PENDING',
            'session_number' => rand(100, 9999),
            'amount_idr' => 50000,
            'photos' => [],
            'decoration_data' => [],
        ], $overrides);

        // Gunakan withoutTimestamps agar created_at custom tidak di-override Eloquent
        $session = Session::withoutTimestamps(fn () => Session::create($data));

        // Helper konversi nilai timestamp ke UTCDateTime MongoDB
        $toUtcDt = function ($val): UTCDateTime {
            if ($val instanceof UTCDateTime) {
                return $val;
            }

            return new UTCDateTime(
                (int) (Carbon::parse($val)->getPreciseTimestamp(3))
            );
        };

        // Paksa set timestamps via raw MongoDB update (bypass Eloquent auto-timestamps)
        $rawUpdate = [];
        if ($customCreatedAt !== null) {
            $rawUpdate['created_at'] = $toUtcDt($customCreatedAt);
        }
        if ($customStartedAt !== null) {
            $rawUpdate['started_at'] = $toUtcDt($customStartedAt);
        }
        if (! empty($rawUpdate)) {
            // Gunakan Session::where()->update() via MongoDB ODM agar _id di-handle benar.
            // Query builder update() TIDAK auto-set updated_at, jadi tidak perlu withoutTimestamps.
            Session::where('_id', $session->_id)->update($rawUpdate);
        }

        return $session->refresh();
    }

    // =========================================================================
    // A. sessions:expire-stale — Skenario PENDING
    // =========================================================================

    #[Test]
    public function expire_pending_session_yang_sudah_timeout(): void
    {
        // Session PENDING dibuat 40 menit lalu (> default 15 menit)
        $session = $this->makeSession([
            'status' => 'PENDING',
            'created_at' => now()->subMinutes(40),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('EXPIRED', $session->status);
    }

    #[Test]
    public function tidak_expire_pending_yang_belum_timeout(): void
    {
        // Session PENDING baru 10 menit lalu (< 30 menit)
        $session = $this->makeSession([
            'status' => 'PENDING',
            'created_at' => now()->subMinutes(10),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('PENDING', $session->status);  // tidak berubah
    }

    #[Test]
    public function expire_active_session_yang_sudah_timeout(): void
    {
        // Session ACTIVE, started_at 90 menit lalu (> default 15 menit)
        $session = $this->makeSession([
            'status' => 'ACTIVE',
            'started_at' => now()->subMinutes(90),
            'created_at' => now()->subMinutes(100),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('EXPIRED', $session->status);
    }

    #[Test]
    public function tidak_expire_active_yang_belum_timeout(): void
    {
        // Session ACTIVE, started_at 10 menit lalu (< 15 menit)
        $session = $this->makeSession([
            'status' => 'ACTIVE',
            'started_at' => now()->subMinutes(10),
            'created_at' => now()->subMinutes(12),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('ACTIVE', $session->status);  // tidak berubah
    }

    #[Test]
    public function tidak_memproses_sesi_terminal_done_cancelled(): void
    {
        $done = $this->makeSession(['status' => 'DONE',      'created_at' => now()->subHours(5)]);
        $cancelled = $this->makeSession(['status' => 'CANCELLED', 'created_at' => now()->subHours(5)]);
        $expired = $this->makeSession(['status' => 'EXPIRED',   'created_at' => now()->subHours(5)]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        // Status tidak berubah
        $this->assertEquals('DONE', $done->fresh()->status);
        $this->assertEquals('CANCELLED', $cancelled->fresh()->status);
        $this->assertEquals('EXPIRED', $expired->fresh()->status);
    }

    #[Test]
    public function expire_multiple_pending_sekaligus(): void
    {
        $s1 = $this->makeSession(['status' => 'PENDING', 'created_at' => now()->subMinutes(50)]);
        $s2 = $this->makeSession(['status' => 'PENDING', 'created_at' => now()->subMinutes(45)]);
        $s3 = $this->makeSession(['status' => 'PENDING', 'created_at' => now()->subMinutes(5)]);  // belum timeout

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertEquals('EXPIRED', $s1->fresh()->status);
        $this->assertEquals('EXPIRED', $s2->fresh()->status);
        $this->assertEquals('PENDING', $s3->fresh()->status);  // masih PENDING
    }

    #[Test]
    public function custom_pending_ttl_via_option(): void
    {
        // Hanya 10 menit lalu — tidak timeout dengan TTL default 30, tapi timeout dengan TTL 5
        $session = $this->makeSession([
            'status' => 'PENDING',
            'created_at' => now()->subMinutes(10),
        ]);

        $this->artisan('sessions:expire-stale --pending-ttl=5')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('EXPIRED', $session->status);
    }

    #[Test]
    public function dry_run_tidak_mengubah_status_sesi(): void
    {
        $session = $this->makeSession([
            'status' => 'PENDING',
            'created_at' => now()->subMinutes(60),
        ]);

        $this->artisan('sessions:expire-stale --dry-run')->assertExitCode(0);

        $session->refresh();
        $this->assertEquals('PENDING', $session->status);  // tidak berubah
    }

    #[Test]
    public function expire_capturing_session_yang_sudah_timeout(): void
    {
        $session = $this->makeSession([
            'status' => 'CAPTURING',
            'phase_started_at' => now()->subMinutes(12),
            'created_at' => now()->subMinutes(20),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertEquals('EXPIRED', $session->fresh()->status);
    }

    #[Test]
    public function expire_decorating_session_yang_sudah_timeout(): void
    {
        $session = $this->makeSession([
            'status' => 'DECORATING',
            'phase_started_at' => now()->subMinutes(20),
            'created_at' => now()->subMinutes(30),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertEquals('EXPIRED', $session->fresh()->status);
    }

    #[Test]
    public function expire_payment_pending_yang_sudah_lewat_expired_at(): void
    {
        $payment = Payment::factory()->create([
            'status' => 'PENDING',
            'expired_at' => now()->subMinute(),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertEquals('EXPIRED', $payment->fresh()->status);
    }

    #[Test]
    public function tidak_expire_payment_yang_masih_aktif(): void
    {
        $payment = Payment::factory()->create([
            'status' => 'PENDING',
            'expired_at' => now()->addMinutes(10),
        ]);

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertEquals('PENDING', $payment->fresh()->status);
    }

    #[Test]
    public function expire_job_mencatat_ringkasan_di_log(): void
    {
        $this->makeSession(['status' => 'PENDING', 'created_at' => now()->subMinutes(40)]);

        Log::shouldReceive('info')
            ->once()
            ->with('[sessions:expire-stale] Selesai', \Mockery::on(function ($ctx) {
                return isset($ctx['pending_expired']) && isset($ctx['active_expired']) && isset($ctx['total']);
            }));

        $this->artisan('sessions:expire-stale')->assertExitCode(0);
    }

    // =========================================================================
    // B. stats:reconcile-daily — Rekonsiliasi Rollup
    // =========================================================================

    #[Test]
    public function reconcile_membuat_daily_stat_untuk_kiosk_yang_ada_sesi(): void
    {
        $yesterday = Carbon::now('Asia/Jakarta')->subDay()->toDateString();
        $tz = new CarbonTimeZone('Asia/Jakarta');

        // Buat session kemarin
        $createdAt = Carbon::createFromFormat('Y-m-d', $yesterday, $tz)->setTime(10, 0, 0)->utc();
        $this->makeSession([
            'kiosk_id' => 'kiosk-reconcile-01',
            'status' => 'DONE',
            'created_at' => $createdAt,
        ]);

        $this->artisan('stats:reconcile-daily')->assertExitCode(0);

        // daily_stats harus ter-create untuk kiosk-reconcile-01 kemarin
        $stat = DailyStat::where('date', $yesterday)
            ->where('kiosk_id', 'kiosk-reconcile-01')
            ->first();

        $this->assertNotNull($stat);
        $this->assertEquals(1, $stat->totals['sessions']);
        $this->assertEquals(1, $stat->totals['completed']);
    }

    #[Test]
    public function reconcile_dengan_tanggal_custom_via_option(): void
    {
        $targetDate = '2025-06-15';
        $tz = new CarbonTimeZone('Asia/Jakarta');
        $createdAt = Carbon::createFromFormat('Y-m-d', $targetDate, $tz)->setTime(14, 0, 0)->utc();

        $this->makeSession([
            'kiosk_id' => 'kiosk-custom-date',
            'status' => 'DONE',
            'created_at' => $createdAt,
        ]);

        $this->artisan("stats:reconcile-daily --date={$targetDate}")->assertExitCode(0);

        $stat = DailyStat::where('date', $targetDate)
            ->where('kiosk_id', 'kiosk-custom-date')
            ->first();

        $this->assertNotNull($stat);
        $this->assertEquals(1, $stat->totals['sessions']);
    }

    #[Test]
    public function reconcile_idempoten_bisa_dijalankan_ulang(): void
    {
        $yesterday = Carbon::now('Asia/Jakarta')->subDay()->toDateString();
        $tz = new CarbonTimeZone('Asia/Jakarta');
        $createdAt = Carbon::createFromFormat('Y-m-d', $yesterday, $tz)->setTime(9, 0, 0)->utc();

        $this->makeSession([
            'kiosk_id' => 'kiosk-idempoten',
            'status' => 'DONE',
            'created_at' => $createdAt,
        ]);

        // Run pertama
        $this->artisan('stats:reconcile-daily')->assertExitCode(0);

        // Run kedua — tidak boleh duplikat dokumen
        $this->artisan('stats:reconcile-daily')->assertExitCode(0);

        $count = DailyStat::where('date', $yesterday)
            ->where('kiosk_id', 'kiosk-idempoten')
            ->count();

        $this->assertEquals(1, $count, 'Hanya boleh ada 1 dokumen per (date, kiosk_id)');
    }

    #[Test]
    public function reconcile_tanpa_sesi_tidak_error(): void
    {
        // DB kosong — tidak ada sesi kemarin
        $this->artisan('stats:reconcile-daily')->assertExitCode(0);
    }

    #[Test]
    public function reconcile_dry_run_tidak_mengubah_data(): void
    {
        $yesterday = Carbon::now('Asia/Jakarta')->subDay()->toDateString();
        $tz = new CarbonTimeZone('Asia/Jakarta');
        $createdAt = Carbon::createFromFormat('Y-m-d', $yesterday, $tz)->setTime(11, 0, 0)->utc();

        $this->makeSession([
            'kiosk_id' => 'kiosk-dry-run',
            'status' => 'DONE',
            'created_at' => $createdAt,
        ]);

        $this->artisan('stats:reconcile-daily --dry-run')->assertExitCode(0);

        // Tidak ada daily_stat yang dibuat
        $stat = DailyStat::where('date', $yesterday)->where('kiosk_id', 'kiosk-dry-run')->first();
        $this->assertNull($stat);
    }

    #[Test]
    public function reconcile_menghitung_revenue_dari_payment_paid(): void
    {
        $yesterday = Carbon::now('Asia/Jakarta')->subDay()->toDateString();
        $tz = new CarbonTimeZone('Asia/Jakarta');
        $createdAt = Carbon::createFromFormat('Y-m-d', $yesterday, $tz)->setTime(10, 0, 0)->utc();

        $session = $this->makeSession([
            'kiosk_id' => 'kiosk-revenue',
            'status' => 'DONE',
            'created_at' => $createdAt,
        ]);

        // Buat payment PAID untuk sesi ini
        Payment::create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => 'kiosk-revenue',
            'method' => 'QRIS',
            'status' => 'PAID',
            'amount_idr' => 75000,
            'paid_at' => $createdAt,
            'midtrans_order_id' => 'ORDER-'.uniqid(),
        ]);

        $this->artisan('stats:reconcile-daily')->assertExitCode(0);

        $stat = DailyStat::where('date', $yesterday)
            ->where('kiosk_id', 'kiosk-revenue')
            ->first();

        $this->assertNotNull($stat);
        $this->assertEquals(75000, $stat->totals['revenue_idr']);
    }

    #[Test]
    public function reconcile_mencatat_log_ringkasan(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->with('[stats:reconcile-daily] Selesai', \Mockery::on(function ($ctx) {
                return isset($ctx['date']) && isset($ctx['processed']);
            }));

        $this->artisan('stats:reconcile-daily')->assertExitCode(0);
    }

    // =========================================================================
    // C. Schedule terdaftar dengan benar
    // =========================================================================

    #[Test]
    public function command_expire_stale_terdaftar_di_artisan(): void
    {
        $this->artisan('sessions:expire-stale --help')->assertExitCode(0);
    }

    #[Test]
    public function command_reconcile_daily_terdaftar_di_artisan(): void
    {
        $this->artisan('stats:reconcile-daily --help')->assertExitCode(0);
    }
}
