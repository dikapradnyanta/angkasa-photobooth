<?php

namespace Tests\Feature\Console;

use App\Models\Kiosk;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: booths:check-offline — AB-31.
 */
#[Group('observability')]
class CheckOfflineBoothsTest extends TestCase
{
    use RefreshMongoDatabase;

    private const URL = 'https://hooks.example.test/alert';

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        config(['alerts.webhook_url' => self::URL, 'alerts.booth_offline_after_minutes' => 5]);
    }

    #[Test]
    public function alerts_for_online_booth_without_recent_heartbeat(): void
    {
        $stale = Kiosk::factory()->create(['status' => 'ONLINE', 'last_ping_at' => now()->subMinutes(20)]);

        $this->artisan('booths:check-offline')->assertExitCode(0);

        Http::assertSent(fn (Request $r) => $r['event'] === 'booth.offline'
            && $r['context']['booth_id'] === (string) $stale->_id);
    }

    #[Test]
    public function does_not_alert_for_fresh_offline_or_maintenance_booths(): void
    {
        Kiosk::factory()->create(['status' => 'ONLINE', 'last_ping_at' => now()->subMinute()]);
        Kiosk::factory()->create(['status' => 'OFFLINE', 'last_ping_at' => now()->subHour()]);
        Kiosk::factory()->create(['status' => 'MAINTENANCE', 'last_ping_at' => now()->subHour()]);

        $this->artisan('booths:check-offline')->assertExitCode(0);

        Http::assertNothingSent();
    }

    #[Test]
    public function online_booth_that_never_sent_heartbeat_is_alerted(): void
    {
        Kiosk::factory()->create(['status' => 'ONLINE', 'last_ping_at' => null]);

        $this->artisan('booths:check-offline')->assertExitCode(0);

        Http::assertSentCount(1);
    }

    #[Test]
    public function same_booth_is_not_alerted_twice_within_dedupe_window(): void
    {
        Kiosk::factory()->create(['status' => 'ONLINE', 'last_ping_at' => now()->subMinutes(30)]);

        $this->artisan('booths:check-offline')->assertExitCode(0);
        $this->artisan('booths:check-offline')->assertExitCode(0);

        Http::assertSentCount(1);
    }

    #[Test]
    public function minutes_option_overrides_threshold(): void
    {
        Kiosk::factory()->create(['status' => 'ONLINE', 'last_ping_at' => now()->subMinutes(10)]);

        $this->artisan('booths:check-offline --minutes=30')->assertExitCode(0);

        Http::assertNothingSent();
    }

    #[Test]
    public function command_is_registered_in_the_scheduler(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'booths:check-offline'));

        $this->assertCount(1, $events);
    }
}
