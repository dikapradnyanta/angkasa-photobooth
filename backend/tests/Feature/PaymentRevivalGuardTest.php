<?php

namespace Tests\Feature;

use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Session;
use App\Services\PaymentStateService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('payment')]
#[Group('race')]
class PaymentRevivalGuardTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function late_settlement_pays_expired_payment_and_reopens_its_session(): void
    {
        $kiosk = Kiosk::factory()->create();
        $session = Session::factory()->expired()->create([
            'kiosk_id' => (string) $kiosk->_id,
            'booth_released_at' => now()->subMinute(),
        ]);
        $payment = Payment::factory()->expired()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $kiosk->_id,
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, $this->settlementPayload($payment));

        $this->assertTrue($applied);
        $this->assertSame('PAID', $payment->fresh()->status);

        $session->refresh();
        $this->assertSame('ACTIVE', $session->status);
        $this->assertNull($session->booth_released_at);
        $this->assertNotNull($session->started_at);
    }

    #[Test]
    public function settlement_with_pending_retry_marks_retry_failed_and_pays_only_one_payment(): void
    {
        $session = Session::factory()->expired()->create();
        $oldPayment = Payment::factory()->expired()->create([
            'session_id' => (string) $session->_id,
        ]);
        $retry = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($oldPayment, $this->settlementPayload($oldPayment));

        $this->assertTrue($applied);
        $this->assertSame('PAID', $oldPayment->fresh()->status);
        $this->assertSame('FAILED', $retry->fresh()->status);
        $this->assertSame(1, Payment::forSession((string) $session->_id)->where('status', 'PAID')->count());
    }

    #[Test]
    public function settlement_refuses_to_create_a_second_paid_payment(): void
    {
        $session = Session::factory()->active()->create();
        $paid = Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
        ]);
        $other = Payment::factory()->expired()->create([
            'session_id' => (string) $session->_id,
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($other, $this->settlementPayload($other));

        $this->assertFalse($applied);
        $this->assertSame('EXPIRED', $other->fresh()->status);
        $this->assertSame('PAID', $paid->fresh()->status);
        $this->assertSame(1, Payment::forSession((string) $session->_id)->where('status', 'PAID')->count());
    }

    #[Test]
    public function late_settlement_keeps_cancelled_session_terminal_when_kiosk_moved_on(): void
    {
        $kiosk = Kiosk::factory()->create();
        $cancelled = Session::factory()->cancelled()->create([
            'kiosk_id' => (string) $kiosk->_id,
            'booth_released_at' => now()->subMinute(),
        ]);
        Session::factory()->active()->create(['kiosk_id' => (string) $kiosk->_id]);
        $payment = Payment::factory()->expired()->create([
            'session_id' => (string) $cancelled->_id,
            'kiosk_id' => (string) $kiosk->_id,
        ]);
        $releasedAt = $cancelled->booth_released_at->toIso8601String();

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, $this->settlementPayload($payment));

        $this->assertTrue($applied);
        $this->assertSame('PAID', $payment->fresh()->status);

        $cancelled->refresh();
        $this->assertSame('CANCELLED', $cancelled->status);
        $this->assertNotNull($cancelled->booth_released_at);
        $this->assertSame($releasedAt, $cancelled->booth_released_at->toIso8601String());
    }

    /**
     * @return array<string, string>
     */
    private function settlementPayload(Payment $payment): array
    {
        return [
            'order_id' => (string) $payment->midtrans_order_id,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'TXN-REVIVAL-'.(string) $payment->getKey(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();
    }
}
