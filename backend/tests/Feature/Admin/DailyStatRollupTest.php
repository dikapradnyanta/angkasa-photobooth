<?php

namespace Tests\Feature\Admin;

use App\Events\SessionStatusChanged;
use App\Listeners\UpdateDailyStatOnStatusChange;
use App\Models\AdminUser;
use App\Models\DailyStat;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Koleksi Rollup Statistik — AB-16
 *
 * Verifikasi:
 *   A. Event dispatched
 *      - SessionStatusChanged di-dispatch saat updateStatus dipanggil
 *      - SessionStatusChanged di-dispatch saat destroy (cancel) dipanggil
 *   B. Listener: dokumen daily_stats dibuat
 *      - Dokumen terbuat dengan date + kiosk_id benar
 *      - Hourly memiliki 24 slot (00–23)
 *      - Totals ter-set benar
 *   C. Listener: hourly akurasi
 *      - Sesi dihitung di slot jam yang benar (WIB)
 *      - completed dihitung hanya untuk status DONE
 *      - revenue_idr dihitung di slot jam paid_at
 *   D. Listener: by_preset akurasi
 *      - Sesi dikelompokkan per preset_id
 *      - Revenue per preset benar
 *   E. Idempoten
 *      - Listener dipanggil dua kali → data tidak double-count
 *      - Dokumen diupsert, bukan insert dua kali
 *   F. Isolasi kiosk
 *      - Sesi kiosk lain tidak masuk ke rollup kiosk ini
 *   G. Unit test Listener langsung
 *      - Handle() langsung tanpa HTTP untuk verifikasi detail
 */
#[Group('dashboard')]
#[Group('daily-stat')]
class DailyStatRollupTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    private string $kioskId;

    private string $presetId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = AdminUser::factory()->create();
        $this->kioskId = 'kiosk-rollup-test';
        $this->presetId = 'preset-rollup-test';
        Sanctum::actingAs($this->admin);
    }

    // =========================================================================
    // A. EVENT DISPATCHED
    // =========================================================================

    #[Test]
    public function event_dispatched_on_update_status(): void
    {
        Event::fake([SessionStatusChanged::class]);

        $session = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse('2025-03-10 10:00:00', 'Asia/Jakarta')->utc(),
        ]);

        $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'CAPTURING',
        ])->assertStatus(200);

        Event::assertDispatched(SessionStatusChanged::class, function ($event) use ($session) {
            return (string) $event->session->_id === (string) $session->_id
                && $event->oldStatus === 'ACTIVE'
                && $event->newStatus === 'CAPTURING';
        });
    }

    #[Test]
    public function event_dispatched_on_destroy(): void
    {
        Event::fake([SessionStatusChanged::class]);

        $session = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'PENDING',
            'created_at' => Carbon::parse('2025-04-10 09:00:00', 'Asia/Jakarta')->utc(),
        ]);

        $this->deleteJson("/api/admin/sessions/{$session->_id}")
            ->assertStatus(200);

        Event::assertDispatched(SessionStatusChanged::class, function ($event) {
            return $event->newStatus === 'CANCELLED';
        });
    }

    // =========================================================================
    // B. DOKUMEN DAILY_STATS DIBUAT
    // =========================================================================

    #[Test]
    public function listener_creates_daily_stat_document(): void
    {
        $date = '2025-05-10';
        $session = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'CAPTURING',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($session, 'CAPTURING', 'DECORATING');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)
            ->where('kiosk_id', $this->kioskId)
            ->first();

        $this->assertNotNull($stat);
        $this->assertEquals($date, $stat->date);
        $this->assertEquals($this->kioskId, $stat->kiosk_id);
    }

    #[Test]
    public function daily_stat_has_24_hourly_slots(): void
    {
        $date = '2025-06-10';
        $session = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 08:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($session, 'PENDING', 'ACTIVE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertNotNull($stat);
        $hourly = $stat->hourly;
        $this->assertCount(24, $hourly);
        // Pastikan slot "00" sampai "23" ada
        for ($h = 0; $h < 24; $h++) {
            $this->assertArrayHasKey(str_pad($h, 2, '0', STR_PAD_LEFT), $hourly);
        }
    }

    #[Test]
    public function totals_calculated_correctly(): void
    {
        $date = '2025-07-10';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        // 2 sesi: 1 DONE, 1 ACTIVE
        $sess1 = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);
        $sess2 = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 11:00:00", 'Asia/Jakarta')->utc(),
        ]);

        // 1 payment PAID untuk sess1
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess1->_id,
            'status' => 'PAID',
            'amount_idr' => 50000,
            'paid_at' => Carbon::parse("{$date} 10:05:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess1, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertEquals(2, $stat->totals['sessions']);
        $this->assertEquals(1, $stat->totals['completed']);
        $this->assertEquals(50000, $stat->totals['revenue_idr']);
    }

    // =========================================================================
    // C. HOURLY AKURASI
    // =========================================================================

    #[Test]
    public function session_counted_in_correct_wib_hour_slot(): void
    {
        $date = '2025-08-10';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // Jam 14:00 WIB = 07:00 UTC
        Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 14:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'PENDING',
            'created_at' => Carbon::parse("{$date} 14:30:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'ACTIVE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();
        $hourly = $stat->hourly;

        // Slot "14" harus ada 2 sesi, slot lain 0
        $this->assertEquals(2, $hourly['14']['sessions']);
        $this->assertEquals(0, $hourly['13']['sessions']);
        $this->assertEquals(0, $hourly['15']['sessions']);
    }

    #[Test]
    public function completed_only_counted_for_done_status(): void
    {
        $date = '2025-09-10';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // 1 DONE + 1 CANCELLED di jam 10 WIB
        Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);
        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'CANCELLED',
            'created_at' => Carbon::parse("{$date} 10:30:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'CANCELLED');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertEquals(2, $stat->hourly['10']['sessions']);
        $this->assertEquals(1, $stat->hourly['10']['completed']); // hanya DONE
    }

    #[Test]
    public function revenue_counted_at_paid_at_hour(): void
    {
        $date = '2025-10-10';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 09:00:00", 'Asia/Jakarta')->utc(),
        ]);

        // Dibuat jam 09, dibayar jam 15 WIB → revenue masuk slot "15"
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess->_id,
            'status' => 'PAID',
            'amount_idr' => 75000,
            'paid_at' => Carbon::parse("{$date} 15:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertEquals(0, $stat->hourly['09']['revenue_idr']);
        $this->assertEquals(75000, $stat->hourly['15']['revenue_idr']);
    }

    // =========================================================================
    // D. BY_PRESET AKURASI
    // =========================================================================

    #[Test]
    public function sessions_grouped_by_preset_id(): void
    {
        $date = '2025-11-10';
        $presetA = 'preset-A';
        $presetB = 'preset-B';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // 2 sesi preset A, 1 sesi preset B
        foreach (range(1, 2) as $i) {
            Session::factory()->create([
                'kiosk_id' => $this->kioskId,
                'preset_id' => $presetA,
                'status' => 'DONE',
                'created_at' => Carbon::parse("{$date} 10:0{$i}:00", 'Asia/Jakarta')->utc(),
            ]);
        }
        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $presetB,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 11:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'ACTIVE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();
        $byPreset = $stat->by_preset;

        $this->assertArrayHasKey($presetA, $byPreset);
        $this->assertArrayHasKey($presetB, $byPreset);
        $this->assertEquals(2, $byPreset[$presetA]['sessions']);
        $this->assertEquals(1, $byPreset[$presetB]['sessions']);
    }

    #[Test]
    public function revenue_per_preset_calculated_correctly(): void
    {
        $date = '2025-12-10';
        $presetA = 'preset-revenue-A';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $presetA,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess->_id,
            'status' => 'PAID',
            'amount_idr' => 60000,
            'paid_at' => Carbon::parse("{$date} 10:05:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertEquals(60000, $stat->by_preset[$presetA]['revenue_idr']);
    }

    // =========================================================================
    // E. IDEMPOTEN
    // =========================================================================

    #[Test]
    public function listener_is_idempotent_called_twice(): void
    {
        $date = '2025-12-15';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess->_id,
            'status' => 'PAID',
            'amount_idr' => 50000,
            'paid_at' => Carbon::parse("{$date} 10:05:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;

        // Panggil 2 kali — harus idempoten
        $listener->handle($event);
        $listener->handle($event);

        $count = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->count();
        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        // Hanya 1 dokumen
        $this->assertEquals(1, $count);
        // Total tidak double-count
        $this->assertEquals(1, $stat->totals['sessions']);
        $this->assertEquals(50000, $stat->totals['revenue_idr']);
    }

    #[Test]
    public function upsert_does_not_duplicate_document(): void
    {
        $date = '2025-12-20';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 09:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'ACTIVE');
        $listener = new UpdateDailyStatOnStatusChange;

        $listener->handle($event);
        $listener->handle($event);
        $listener->handle($event);

        $this->assertEquals(
            1,
            DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->count()
        );
    }

    // =========================================================================
    // F. ISOLASI KIOSK
    // =========================================================================

    #[Test]
    public function other_kiosk_sessions_not_included(): void
    {
        $date = '2025-12-25';
        $kioskOther = 'kiosk-other-rollup';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // 1 sesi kiosk ini, 2 sesi kiosk lain
        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);
        foreach (range(1, 2) as $i) {
            Session::factory()->create([
                'kiosk_id' => $kioskOther,
                'preset_id' => $this->presetId,
                'status' => 'DONE',
                'created_at' => Carbon::parse("{$date} 10:0{$i}:00", 'Asia/Jakarta')->utc(),
            ]);
        }

        $event = new SessionStatusChanged($sess, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        // Hanya 1 sesi (milik kiosk ini), bukan 3
        $this->assertEquals(1, $stat->totals['sessions']);
    }

    // =========================================================================
    // G. UNIT TEST LISTENER LANGSUNG (DailyStat::emptyHourly)
    // =========================================================================

    #[Test]
    public function empty_hourly_has_correct_structure(): void
    {
        $hourly = DailyStat::emptyHourly();

        $this->assertCount(24, $hourly);

        for ($h = 0; $h < 24; $h++) {
            $key = str_pad($h, 2, '0', STR_PAD_LEFT);
            $this->assertArrayHasKey($key, $hourly);
            $this->assertEquals(0, $hourly[$key]['sessions']);
            $this->assertEquals(0, $hourly[$key]['completed']);
            $this->assertEquals(0, $hourly[$key]['revenue_idr']);
        }
    }

    #[Test]
    public function find_or_create_for_day_is_idempotent(): void
    {
        $date = '2025-12-28';
        $this->clearMongoCollections(['daily_stats']);

        $stat1 = DailyStat::findOrCreateForDay($date, $this->kioskId);
        $stat2 = DailyStat::findOrCreateForDay($date, $this->kioskId);

        // Harus mengembalikan dokumen yang sama
        $this->assertEquals((string) $stat1->_id, (string) $stat2->_id);
        $this->assertEquals(
            1,
            DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->count()
        );
    }

    #[Test]
    public function event_has_correct_old_and_new_status(): void
    {
        Event::fake([SessionStatusChanged::class]);

        $session = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'CAPTURING',
            'created_at' => Carbon::parse('2025-12-30 10:00:00', 'Asia/Jakarta')->utc(),
        ]);

        $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'DECORATING',
        ])->assertStatus(200);

        Event::assertDispatched(SessionStatusChanged::class, function ($e) {
            return $e->oldStatus === 'CAPTURING' && $e->newStatus === 'DECORATING';
        });
    }

    #[Test]
    public function unpaid_sessions_have_zero_revenue(): void
    {
        $date = '2025-12-31';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'CANCELLED',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);

        // Payment PENDING (bukan PAID) — tidak boleh masuk revenue
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess->_id,
            'status' => 'PENDING',
            'amount_idr' => 50000,
            'paid_at' => null,
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'CANCELLED');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        $this->assertEquals(0, $stat->totals['revenue_idr']);
    }

    #[Test]
    public function multiple_payments_same_day_summed_in_totals(): void
    {
        $date = '2025-11-15';
        $this->clearMongoCollections(['photo_sessions', 'payments', 'daily_stats']);

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'DONE',
            'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
        ]);

        // 2 payment PAID berbeda untuk hari yang sama
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => (string) $sess->_id,
            'status' => 'PAID',
            'amount_idr' => 30000,
            'paid_at' => Carbon::parse("{$date} 10:05:00", 'Asia/Jakarta')->utc(),
        ]);
        Payment::factory()->create([
            'kiosk_id' => $this->kioskId,
            'session_id' => 'other-session',
            'status' => 'PAID',
            'amount_idr' => 20000,
            'paid_at' => Carbon::parse("{$date} 11:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'DECORATING', 'DONE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        // Revenue total harus 50rb (30rb + 20rb)
        $this->assertEquals(50000, $stat->totals['revenue_idr']);
    }

    #[Test]
    public function midnight_boundary_wib_session_in_correct_day(): void
    {
        // Jam 00:30 WIB = 17:30 UTC hari sebelumnya
        $date = '2025-11-20';
        $prevDate = '2025-11-19';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // Sesi jam 00:30 WIB tanggal 2025-11-20 = UTC 17:30 2025-11-19
        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $this->presetId,
            'status' => 'ACTIVE',
            'created_at' => Carbon::parse("{$date} 00:30:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'PENDING', 'ACTIVE');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        // Harus masuk tanggal WIB = 2025-11-20
        $statToday = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();
        $statPrev = DailyStat::where('date', $prevDate)->where('kiosk_id', $this->kioskId)->first();

        $this->assertNotNull($statToday);
        $this->assertEquals(1, $statToday->totals['sessions']);
        $this->assertNull($statPrev); // hari sebelumnya tidak ada dokumen
    }

    #[Test]
    public function completed_count_in_by_preset_matches_done_sessions(): void
    {
        $date = '2025-11-25';
        $presetA = 'preset-done-check';
        $this->clearMongoCollections(['photo_sessions', 'daily_stats']);

        // 3 sesi preset A: 2 DONE + 1 ACTIVE
        foreach (['DONE', 'DONE', 'ACTIVE'] as $status) {
            Session::factory()->create([
                'kiosk_id' => $this->kioskId,
                'preset_id' => $presetA,
                'status' => $status,
                'created_at' => Carbon::parse("{$date} 10:00:00", 'Asia/Jakarta')->utc(),
            ]);
        }

        $sess = Session::factory()->create([
            'kiosk_id' => $this->kioskId,
            'preset_id' => $presetA,
            'status' => 'CAPTURING',
            'created_at' => Carbon::parse("{$date} 11:00:00", 'Asia/Jakarta')->utc(),
        ]);

        $event = new SessionStatusChanged($sess, 'ACTIVE', 'CAPTURING');
        $listener = new UpdateDailyStatOnStatusChange;
        $listener->handle($event);

        $stat = DailyStat::where('date', $date)->where('kiosk_id', $this->kioskId)->first();

        // Total 4 sesi preset A, 2 completed
        $this->assertEquals(4, $stat->by_preset[$presetA]['sessions']);
        $this->assertEquals(2, $stat->by_preset[$presetA]['completed']);
    }
}
