<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\Session;
use App\Services\MidtransApiException;
use App\Services\MidtransService;
use App\Services\PaymentStateService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('payment')]
#[Group('midtrans')]
class PaymentSettlementFixTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    #[Test]
    public function late_settlement_reopens_expired_session(): void
    {
        $session = Session::factory()->expired()->create([
            'booth_released_at' => now()->subMinute(),
        ]);
        $payment = Payment::factory()->expired()->create([
            'session_id' => (string) $session->_id,
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'TXN-LATE-SETTLEMENT',
        ]);

        $this->assertTrue($applied);

        $payment->refresh();
        $session->refresh();

        $this->assertSame('PAID', $payment->status);
        $this->assertSame('TXN-LATE-SETTLEMENT', $payment->midtrans_txn_id);
        $this->assertSame('ACTIVE', $session->status);
        $this->assertNull($session->booth_released_at);
        $this->assertNotNull($session->started_at);
        $this->assertSame((string) $payment->_id, $session->payment_id);
    }

    #[Test]
    public function settlement_of_decorating_session_without_handoff_releases_booth(): void
    {
        $session = Session::factory()->decorating()->create([
            'booth_release_pending_at' => now(),
            'handoff_used_at' => null,
        ]);
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'TXN-NO-HANDOFF',
        ]);

        $this->assertTrue($applied);

        $session->refresh();

        $this->assertSame('DONE', $session->status);
        $this->assertNotNull($session->booth_released_at);
        $this->assertNull(Session::activeForKiosk((string) $session->kiosk_id)->first());
    }

    #[Test]
    public function settlement_of_decorating_session_with_handoff_keeps_booth_release_pending(): void
    {
        $session = Session::factory()->decorating()->create([
            'booth_release_pending_at' => now(),
            'handoff_used_at' => now(),
        ]);
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
        ]);

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'TXN-WITH-HANDOFF',
        ]);

        $this->assertTrue($applied);

        $session->refresh();

        $this->assertSame('DONE', $session->status);
        $this->assertNull($session->booth_released_at);
    }

    #[Test]
    public function gateway_deny_marks_pending_payment_failed(): void
    {
        $payment = Payment::factory()->create();

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, [
            'status_code' => '200',
            'transaction_status' => 'deny',
            'fraud_status' => 'accept',
        ]);

        $this->assertTrue($applied);

        $payment->refresh();
        $this->assertSame('FAILED', $payment->status);
    }

    #[Test]
    public function settlement_with_fraud_challenge_is_ignored(): void
    {
        $payment = Payment::factory()->create();

        $applied = app(PaymentStateService::class)->applyGatewayStatus($payment, [
            'status_code' => '200',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]);

        $this->assertFalse($applied);

        $payment->refresh();
        $this->assertSame('PENDING', $payment->status);
    }

    #[Test]
    public function cancel_returns_gateway_body_on_success(): void
    {
        Http::fake([
            '*/v2/*/cancel' => Http::response([
                'status_code' => '200',
                'transaction_id' => 'TXN-CANCEL-OK',
            ], 200),
        ]);

        $result = app(MidtransService::class)->cancel('AB-CANCEL-OK');

        $this->assertSame('200', $result['status_code']);
        $this->assertSame('TXN-CANCEL-OK', $result['transaction_id']);
    }

    #[Test]
    public function cancel_throws_when_gateway_rejects(): void
    {
        Http::fake([
            '*/v2/*/cancel' => Http::response([
                'status_code' => '500',
                'status_message' => 'Gateway sedang bermasalah',
            ], 500),
        ]);

        $this->expectException(MidtransApiException::class);

        app(MidtransService::class)->cancel('AB-CANCEL-ERR');
    }

    #[Test]
    public function charge_retry_uses_existing_gateway_order(): void
    {
        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'order_id' => 'AB-ALREADY-EXISTS',
                'transaction_id' => 'TXN-EXISTING',
            ], 200),
            '*/v2/charge' => Http::response([
                'status_code' => '500',
                'status_message' => 'Sandbox sedang bermasalah',
            ], 500),
        ]);

        $result = app(MidtransService::class)->createCharge('AB-ALREADY-EXISTS', 25000, 'QRIS');

        $this->assertSame('TXN-EXISTING', $result['transaction_id']);
        $this->assertCount(1, Http::recorded(
            fn (Request $request): bool => $request->method() === 'POST' && str_contains($request->url(), '/v2/charge')
        ));
        $this->assertCount(1, Http::recorded(
            fn (Request $request): bool => $request->method() === 'GET' && str_contains($request->url(), '/status')
        ));
    }

    #[Test]
    public function admin_cancel_detects_settled_payment_without_failing_it(): void
    {
        $payment = Payment::factory()->create();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'transaction_id' => 'TXN-ADMIN-SETTLED',
            ], 200),
            '*/v2/*/cancel' => Http::response(['status_code' => '200'], 200),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'PAID');

        $payment->refresh();
        $this->assertSame('PAID', $payment->status);
        $this->assertCount(0, Http::recorded(
            fn (Request $request): bool => str_contains($request->url(), '/cancel')
        ));
    }

    #[Test]
    public function admin_cancel_marks_failed_after_successful_gateway_cancel(): void
    {
        $payment = Payment::factory()->create();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'fraud_status' => 'accept',
            ], 200),
            '*/v2/*/cancel' => Http::response(['status_code' => '200'], 200),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'FAILED');

        $payment->refresh();
        $this->assertSame('FAILED', $payment->status);
    }

    #[Test]
    public function admin_cancel_does_not_mark_failed_when_gateway_cancel_fails(): void
    {
        $payment = Payment::factory()->create();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'fraud_status' => 'accept',
            ], 200),
            '*/v2/*/cancel' => Http::response([
                'status_code' => '500',
                'status_message' => 'Gateway sedang bermasalah',
            ], 500),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertStatus(502)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');

        $payment->refresh();
        $this->assertSame('PENDING', $payment->status);
    }

    #[Test]
    public function admin_cancel_returns_conflict_for_rejected_gateway_cancel(): void
    {
        $payment = Payment::factory()->create();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'fraud_status' => 'accept',
            ], 200),
            '*/v2/*/cancel' => Http::response([
                'status_code' => '404',
                'status_message' => 'Transaction not found',
            ], 404),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');

        $payment->refresh();
        $this->assertSame('PENDING', $payment->status);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }
}
