<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Session;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('payment')]
#[Group('kiosk')]
class PaymentKioskScopeTest extends TestCase
{
    use RefreshMongoDatabase;

    private Kiosk $kioskA;

    private Kiosk $kioskB;

    private AdminUser $adminA;

    private Session $sessionA;

    private Session $sessionB;

    #[Test]
    public function scoped_operator_cannot_list_another_kiosks_payments(): void
    {
        $foreign = Payment::factory()->create([
            'invoice_ref' => 'INV-FOREIGN-00001',
            'session_id' => (string) $this->sessionB->_id,
            'kiosk_id' => (string) $this->kioskB->_id,
        ]);

        $response = $this->getJson('/api/admin/payments');

        $response->assertOk()->assertJsonPath('meta.total', 0);
        $this->assertNotContains(
            $foreign->invoice_ref,
            collect($response->json('data'))->pluck('invoice_ref')->all()
        );
    }

    #[Test]
    public function foreign_payment_routes_are_forbidden_and_leave_the_payment_untouched(): void
    {
        $foreign = Payment::factory()->create([
            'session_id' => (string) $this->sessionB->_id,
            'kiosk_id' => (string) $this->kioskB->_id,
            'midtrans_order_id' => 'AB-FOREIGN-ORDER',
        ]);

        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '200'], 200)]);

        foreach ([
            ['GET', "/api/admin/payments/{$foreign->_id}"],
            ['POST', "/api/admin/payments/{$foreign->_id}/cancel"],
            ['GET', "/api/admin/payments/{$foreign->_id}/status"],
        ] as [$method, $url]) {
            $this->json($method, $url, [], ['Accept' => 'application/json'])
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN')
                ->assertJsonPath('error.message', 'Akses ke kiosk lain tidak diizinkan.');
        }

        $this->assertSame('PENDING', $foreign->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    public function charging_a_foreign_session_is_forbidden_without_calling_midtrans(): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '201'], 200)]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $this->sessionB->_id,
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        Http::assertNothingSent();
        $this->assertSame(0, Payment::forSession((string) $this->sessionB->_id)->count());
    }

    #[Test]
    public function successful_charge_creates_one_payment_carrying_the_gateway_payload(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'TXN-KIOSK-OK',
                'qr_string' => 'QRIS-KIOSK-STRING',
                'actions' => [],
            ], 200),
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $this->sessionA->_id,
            'method' => 'QRIS',
        ])->assertStatus(201)
            ->assertJsonPath('message', 'Tagihan pembayaran berhasil dibuat.')
            ->assertJsonPath('data.qr_string', 'QRIS-KIOSK-STRING');

        $payments = Payment::forSession((string) $this->sessionA->_id)->get();

        $this->assertCount(1, $payments);
        $this->assertSame('TXN-KIOSK-OK', $payments->first()->midtrans_txn_id);
        $this->assertSame('QRIS-KIOSK-STRING', $payments->first()->midtrans_payload['qr_string']);
    }

    #[Test]
    public function gateway_error_marks_the_local_payment_failed(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '500',
                'status_message' => 'Gateway sedang bermasalah',
            ], 500),
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $this->sessionA->_id,
        ])->assertStatus(502)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');

        $this->assertSame(1, Payment::forSession((string) $this->sessionA->_id)->count());
        $this->assertSame('FAILED', Payment::forSession((string) $this->sessionA->_id)->first()->status);
    }

    #[Test]
    public function second_charge_rejects_the_pending_payment_without_calling_gateway_again(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'TXN-KIOSK-RETRY',
            ], 200),
        ]);

        $this->postJson('/api/admin/payments/charge', ['session_id' => (string) $this->sessionA->_id])
            ->assertStatus(201);

        $this->postJson('/api/admin/payments/charge', ['session_id' => (string) $this->sessionA->_id])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'PAYMENT_ALREADY_EXISTS');

        $this->assertCount(1, Http::recorded(
            fn (Request $request): bool => str_contains($request->url(), '/v2/charge')
        ));
        $this->assertSame(1, Payment::forSession((string) $this->sessionA->_id)->count());
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->kioskA = Kiosk::factory()->create(['name' => 'Kiosk A']);
        $this->kioskB = Kiosk::factory()->create(['name' => 'Kiosk B']);
        $this->adminA = AdminUser::factory()->create(['kiosk_id' => (string) $this->kioskA->_id]);
        $this->sessionA = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kioskA->_id,
            'amount_idr' => 35000,
        ]);
        $this->sessionB = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kioskB->_id,
            'amount_idr' => 35000,
        ]);

        Sanctum::actingAs($this->adminA);
    }
}
