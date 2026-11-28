<?php

namespace Tests\Feature\Booth;

use App\Http\Controllers\Booth\BoothController;
use App\Models\AdminUser;
use App\Models\Kiosk;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

class HeartbeatTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function for_admin_creates_a_new_kiosk_instead_of_reusing_an_unclaimed_one(): void
    {
        $unclaimed = Kiosk::factory()->create(['name' => 'Kiosk Lama']);
        $admin = AdminUser::factory()->create(['name' => 'Admin Baru']);

        $kiosk = Kiosk::forAdmin($admin);

        $this->assertNotNull($kiosk);
        $this->assertNotSame((string) $unclaimed->_id, (string) $kiosk->_id);
        $this->assertSame('Kiosk Admin Baru', $kiosk->name);
        $this->assertSame((string) $kiosk->_id, (string) $admin->fresh()->kiosk_id);
        $this->assertSame(2, Kiosk::count());
    }

    #[Test]
    public function heartbeat_marks_kiosk_online_and_refreshes_last_ping(): void
    {
        $oldPing = now()->subHours(2);
        $kiosk = Kiosk::factory()->offline()->create(['last_ping_at' => $oldPing]);
        $admin = AdminUser::factory()->create(['kiosk_id' => (string) $kiosk->_id]);

        $request = Request::create('/api/booth/heartbeat', 'POST');
        $request->setUserResolver(fn (?string $guard = null): AdminUser => $admin);

        $response = app(BoothController::class)->heartbeat($request);
        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $payload['status']);
        $this->assertSame((string) $kiosk->_id, $payload['data']['booth_id']);
        $this->assertTrue($payload['data']['is_online']);

        $kiosk->refresh();
        $this->assertSame('ONLINE', $kiosk->status);
        $this->assertTrue($kiosk->last_ping_at->greaterThan($oldPing));
    }
}
