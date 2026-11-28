<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('payment')]
#[Group('cache')]
class ClientPaymentStatusThrottleTest extends TestCase
{
    use RefreshMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    #[Test]
    public function consecutive_status_requests_check_gateway_once(): void
    {
        config(['services.midtrans.simulate' => false]);

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $session = Session::factory()->decorating()->create([
            'share_token' => 'client-token-throttle-1234567890',
        ]);

        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $headers = ['X-Client-Token' => $session->share_token];

        $this->withHeaders($headers)
            ->getJson('/api/client/payments/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'PENDING');

        $this->withHeaders($headers)
            ->getJson('/api/client/payments/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'PENDING');

        Http::assertSentCount(1);
    }
}
