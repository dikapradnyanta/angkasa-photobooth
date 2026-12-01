<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Session;
use App\Services\PaymentStateService;
use Laravel\Sanctum\Sanctum;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('invoice')]
#[Group('race')]
class InvoiceCancelRaceTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    #[Test]
    public function cancel_marks_pending_invoice_failed_with_reason_and_timestamp(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-RACE-00001',
            'status' => 'PENDING',
        ]);

        $this->postJson("/api/admin/invoices/{$payment->_id}/cancel", [
            'reason' => 'Ruang ditutup',
        ])->assertOk()
            ->assertJsonPath('data.status', 'FAILED')
            ->assertJsonPath('message', 'Invoice berhasil dibatalkan.');

        $updated = $payment->fresh();
        $this->assertSame('FAILED', $updated->status);
        $this->assertNotNull($updated->cancelled_at);
        $this->assertSame('Ruang ditutup', $updated->cancel_reason);
    }

    #[Test]
    public function cancel_returns_conflict_when_payment_settles_before_the_guarded_write(): void
    {
        $session = Session::factory()->active()->create();
        $payment = Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-RACE-00002',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        // A stale full-model save would fire this event; the guarded update does not.
        // The mock below is what deterministically interleaves the webhook settlement.
        $real = new PaymentStateService;
        Payment::updating(function (Payment $model) use ($real): void {
            if ($model->status === 'FAILED') {
                $real->markPaid($model);
            }
        });

        $payments = Mockery::mock(PaymentStateService::class)->makePartial();
        $payments->shouldReceive('markUnsettled')
            ->once()
            ->andReturnUsing(function (Payment $target, string $status, array $attributes) use ($real): bool {
                $real->markPaid($target);

                return $real->markUnsettled($target, $status, $attributes);
            });
        $this->app->instance(PaymentStateService::class, $payments);

        $this->postJson("/api/admin/invoices/{$payment->_id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'CANNOT_CANCEL');

        $this->assertSame('PAID', $payment->fresh()->status);
    }

    #[Test]
    public function mark_paid_returns_conflict_when_payment_settles_before_the_guarded_write(): void
    {
        $session = Session::factory()->active()->create();
        $payment = Payment::factory()->create([
            'invoice_number' => 3,
            'invoice_ref' => 'INV-RACE-00003',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $real = new PaymentStateService;
        $payments = Mockery::mock(PaymentStateService::class)->makePartial();
        $payments->shouldReceive('markPaid')
            ->once()
            ->andReturnUsing(function (Payment $target, array $attributes) use ($real): bool {
                $real->markPaid($target, $attributes);

                return $real->markPaid($target, $attributes);
            });
        $this->app->instance(PaymentStateService::class, $payments);

        $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'CANNOT_UPDATE');

        $updated = $payment->fresh();
        $this->assertSame('PAID', $updated->status);
        $this->assertNotNull($updated->paid_at);
    }

    #[Test]
    public function cancel_still_rejects_a_foreign_kiosk_invoice(): void
    {
        $kioskA = Kiosk::factory()->create();
        $kioskB = Kiosk::factory()->create();
        $foreign = Payment::factory()->create([
            'invoice_number' => 4,
            'invoice_ref' => 'INV-RACE-00004',
            'kiosk_id' => (string) $kioskB->_id,
            'status' => 'PENDING',
        ]);

        Sanctum::actingAs(AdminUser::factory()->create(['kiosk_id' => (string) $kioskA->_id]));

        $this->postJson("/api/admin/invoices/{$foreign->_id}/cancel")
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->assertSame('PENDING', $foreign->fresh()->status);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }
}
