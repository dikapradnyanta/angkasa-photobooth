<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\Session;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Integrasi Payment Gateway Sandbox — AB-60
 *
 * Skenario:
 * A. Charge (POST /api/admin/payments/charge)
 *    - Membuat tagihan QRIS/e-wallet via Midtrans (mock)
 *    - Validasi session_id, status sesi, duplikasi payment, nominal
 * B. List Payments (GET /api/admin/payments)
 *    - Pagination, filter status/method/session_id
 * C. Detail Payment (GET /api/admin/payments/{id})
 *    - 200 data, 404 not found
 * D. Cancel (POST /api/admin/payments/{id}/cancel)
 *    - Batalkan pembayaran PENDING, tolak non-PENDING
 * E. Check Status (GET /api/admin/payments/{id}/status)
 *    - Cek status real-time via Midtrans API (mock)
 * F. Otorisasi
 *    - Semua endpoint butuh admin auth
 */
#[Group('payment')]
#[Group('midtrans')]
class PaymentChargeTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    // =========================================================================
    // A. CHARGE — MEMBUAT TAGIHAN
    // =========================================================================

    #[Test]
    public function charge_creates_payment_with_qris(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);

        // Mock Midtrans API response
        $this->mockMidtransCharge([
            'status_code' => '201',
            'status_message' => 'OK, QRIS transaction is created',
            'transaction_id' => 'TXN-MOCK-001',
            'order_id' => 'will-be-overwritten',
            'gross_amount' => '35000.00',
            'payment_type' => 'qris',
            'qr_string' => '00020101021226660014COM.GO-JEK.WWW',
            'actions' => [
                ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/mock.png'],
            ],
        ]);

        $response = $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
            'method' => 'QRIS',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Tagihan pembayaran berhasil dibuat.')
            ->assertJsonStructure([
                'data' => ['payment', 'qr_string', 'qr_url', 'deep_link', 'expires_at'],
            ]);

        // Payment tersimpan di DB
        $this->assertDatabaseHas('payments', [
            'session_id' => (string) $session->_id,
            'method' => 'QRIS',
            'status' => 'PENDING',
            'amount_idr' => 35000,
        ]);
    }

    #[Test]
    public function charge_returns_qr_string_from_midtrans(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 50000]);

        $this->mockMidtransCharge([
            'status_code' => '201',
            'transaction_id' => 'TXN-MOCK-002',
            'qr_string' => 'QRIS-STRING-CONTENT-HERE',
            'actions' => [
                ['name' => 'generate-qr-code', 'url' => 'https://midtrans.com/qr.png'],
            ],
        ]);

        $response = $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.qr_string', 'QRIS-STRING-CONTENT-HERE')
            ->assertJsonPath('data.qr_url', 'https://midtrans.com/qr.png');
    }

    #[Test]
    public function charge_defaults_to_qris_when_method_not_specified(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 25000]);
        $this->mockMidtransCharge(['status_code' => '201', 'transaction_id' => 'TXN-X']);

        $response = $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ]);

        $response->assertStatus(201);

        $payment = Payment::where('session_id', (string) $session->_id)->first();
        $this->assertEquals('QRIS', $payment->method);
    }

    #[Test]
    public function charge_returns_404_when_session_not_found(): void
    {
        $this->postJson('/api/admin/payments/charge', [
            'session_id' => '000000000000000000000000',
        ])->assertStatus(404)
            ->assertJsonPath('error.code', 'SESSION_NOT_FOUND');
    }

    #[Test]
    public function charge_rejects_terminal_session(): void
    {
        $session = Session::factory()->done()->create(['amount_idr' => 35000]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    #[Test]
    public function charge_rejects_expired_session(): void
    {
        $session = Session::factory()->expired()->create(['amount_idr' => 35000]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    #[Test]
    public function charge_rejects_if_pending_payment_exists(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);
        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'PAYMENT_ALREADY_EXISTS');
    }

    #[Test]
    public function charge_rejects_if_already_paid(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);
        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'ALREADY_PAID');
    }

    #[Test]
    public function charge_rejects_zero_amount(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 0]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_AMOUNT');
    }

    #[Test]
    public function charge_validates_session_id_required(): void
    {
        $response = $this->postJson('/api/admin/payments/charge', []);
        $this->assertValidationError($response, 'session_id');
    }

    #[Test]
    public function charge_validates_method_must_be_valid(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);

        $response = $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
            'method' => 'BITCOIN',
        ]);
        $this->assertValidationError($response, 'method');
    }

    #[Test]
    public function charge_returns_502_when_midtrans_fails(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);

        // Mock Midtrans to return error
        $this->mockMidtransCharge([
            'status_code' => '500',
            'status_message' => 'Internal Server Error',
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(502)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');
    }

    #[Test]
    public function charge_saves_midtrans_order_id_and_txn_id(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);

        $this->mockMidtransCharge([
            'status_code' => '201',
            'transaction_id' => 'TXN-SAVED-123',
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(201);

        $payment = Payment::where('session_id', (string) $session->_id)->first();
        $this->assertNotNull($payment->midtrans_order_id);
        $this->assertStringStartsWith('AB-', $payment->midtrans_order_id);
        $this->assertEquals('TXN-SAVED-123', $payment->midtrans_txn_id);
    }

    #[Test]
    public function charge_sets_expiry_to_15_minutes(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);
        $this->mockMidtransCharge(['status_code' => '201', 'transaction_id' => 'TXN-X']);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertStatus(201);

        $payment = Payment::where('session_id', (string) $session->_id)->first();
        $this->assertNotNull($payment->expired_at);
        // Selisih seharusnya sekitar 15 menit (±1 menit toleransi test)
        $diff = (int) abs(now()->diffInMinutes($payment->expired_at));
        $this->assertGreaterThanOrEqual(14, $diff);
        $this->assertLessThanOrEqual(16, $diff);
    }

    #[Test]
    public function charge_replaces_pending_payment_when_qr_already_expired(): void
    {
        $session = Session::factory()->active()->create(['amount_idr' => 35000]);
        $oldPayment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
            'expired_at' => now()->subMinute(),
        ]);

        $this->mockMidtransCharge([
            'status_code' => '201',
            'transaction_id' => 'TXN-RETRY-QR',
            'qr_string' => 'QRIS-STRING-BARU',
            'actions' => [
                ['name' => 'generate-qr-code', 'url' => 'https://midtrans.com/qr-baru.png'],
            ],
        ]);

        $this->postJson('/api/admin/payments/charge', [
            'session_id' => (string) $session->_id,
        ])->assertCreated()
            ->assertJsonPath('data.qr_string', 'QRIS-STRING-BARU')
            ->assertJsonPath('data.qr_code_url', 'https://midtrans.com/qr-baru.png')
            ->assertJsonStructure(['data' => ['payment_id', 'expired_at']]);

        $this->assertSame('EXPIRED', $oldPayment->fresh()->status);
        $this->assertSame(2, Payment::forSession((string) $session->_id)->count());
    }

    // =========================================================================
    // B. LIST PAYMENTS
    // =========================================================================

    #[Test]
    public function list_returns_empty_when_no_payments(): void
    {
        $this->getJson('/api/admin/payments')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data')
            ->assertJsonStructure(['data', 'meta']);
    }

    #[Test]
    public function list_returns_payments_with_pagination(): void
    {
        Payment::factory()->count(20)->create();

        $this->getJson('/api/admin/payments?per_page=10')
            ->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.last_page', 2);
    }

    #[Test]
    public function list_filters_by_status(): void
    {
        Payment::factory()->count(3)->create(['status' => 'PENDING']);
        Payment::factory()->count(2)->paid()->create();

        $this->getJson('/api/admin/payments?status=PAID')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    #[Test]
    public function list_filters_by_method(): void
    {
        Payment::factory()->count(3)->create(['method' => 'QRIS']);
        Payment::factory()->count(1)->create(['method' => 'GOPAY']);

        $this->getJson('/api/admin/payments?method=QRIS')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    #[Test]
    public function list_filters_by_session_id(): void
    {
        $sessionId = 'session-abc-123';
        Payment::factory()->count(2)->create(['session_id' => $sessionId]);
        Payment::factory()->count(3)->create(); // other sessions

        $this->getJson("/api/admin/payments?session_id={$sessionId}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    // =========================================================================
    // C. DETAIL PAYMENT
    // =========================================================================

    #[Test]
    public function show_returns_payment_data(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 50000]);

        $this->getJson("/api/admin/payments/{$payment->_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.amount_idr', 50000);
    }

    #[Test]
    public function show_returns_404_for_unknown_id(): void
    {
        $this->getJson('/api/admin/payments/000000000000000000000000')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'PAYMENT_NOT_FOUND');
    }

    // =========================================================================
    // D. CANCEL PAYMENT
    // =========================================================================

    #[Test]
    public function cancel_sets_pending_payment_to_failed(): void
    {
        $payment = Payment::factory()->create(['status' => 'PENDING']);

        // Mock Midtrans cancel — success
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '200'], 200),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Pembayaran berhasil dibatalkan.');

        $payment->refresh();
        $this->assertEquals('FAILED', $payment->status);
    }

    #[Test]
    public function cancel_rejects_non_pending_payment(): void
    {
        $payment = Payment::factory()->paid()->create();

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CANNOT_CANCEL');
    }

    #[Test]
    public function cancel_returns_404_for_unknown_id(): void
    {
        $this->postJson('/api/admin/payments/000000000000000000000000/cancel')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'PAYMENT_NOT_FOUND');
    }

    #[Test]
    public function cancel_does_not_mark_failed_when_midtrans_api_fails(): void
    {
        $payment = Payment::factory()->create(['status' => 'PENDING']);

        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '500'], 500),
        ]);

        $this->postJson("/api/admin/payments/{$payment->_id}/cancel")
            ->assertStatus(502)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');

        $payment->refresh();
        $this->assertEquals('PENDING', $payment->status);
    }

    // =========================================================================
    // E. CHECK STATUS
    // =========================================================================

    #[Test]
    public function check_status_returns_midtrans_status(): void
    {
        $payment = Payment::factory()->create();

        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'order_id' => $payment->midtrans_order_id,
            ], 200),
        ]);

        $this->getJson("/api/admin/payments/{$payment->_id}/status")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['payment', 'midtrans_status']]);
    }

    #[Test]
    public function check_status_returns_404_for_unknown_id(): void
    {
        $this->getJson('/api/admin/payments/000000000000000000000000/status')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'PAYMENT_NOT_FOUND');
    }

    #[Test]
    public function check_status_applies_settlement_when_webhook_is_late(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 35000]);

        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => '35000',
                'transaction_id' => 'TXN-LATE-WEBHOOK',
                'order_id' => $payment->midtrans_order_id,
            ], 200),
        ]);

        $this->getJson("/api/admin/payments/{$payment->_id}/status")->assertOk();

        $payment->refresh();
        $this->assertSame('PAID', $payment->status);
        $this->assertSame('TXN-LATE-WEBHOOK', $payment->midtrans_txn_id);
    }

    // =========================================================================
    // F. OTORISASI
    // =========================================================================

    #[Test]
    public function all_payment_endpoints_require_admin_auth(): void
    {
        $this->refreshApplication(); // Reset actingAs

        $payment = Payment::factory()->create();
        $session = Session::factory()->active()->create();

        $endpoints = [
            ['POST', '/api/admin/payments/charge'],
            ['GET',  '/api/admin/payments'],
            ['GET',  "/api/admin/payments/{$payment->_id}"],
            ['POST', "/api/admin/payments/{$payment->_id}/cancel"],
            ['GET',  "/api/admin/payments/{$payment->_id}/status"],
        ];

        foreach ($endpoints as [$method, $url]) {
            $response = $this->json($method, $url, [], ['Accept' => 'application/json']);
            $this->assertEquals(401, $response->status(), "Expected 401 for {$method} {$url}");
        }
    }

    // =========================================================================
    // SETUP & HELPERS
    // =========================================================================

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    /**
     * Mock Midtrans HTTP API untuk createCharge.
     * MidtransService memanggil HTTP POST ke /v2/charge — kita mock via Http::fake.
     */
    private function mockMidtransCharge(array $midtransResponse): void
    {
        $defaults = [
            'status_code' => '201',
            'status_message' => 'OK',
            'transaction_id' => 'TXN-MOCK-'.uniqid(),
            'payment_type' => 'qris',
            'gross_amount' => '35000.00',
            'qr_string' => null,
            'actions' => [],
        ];

        $body = array_merge($defaults, $midtransResponse);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response($body, 200),
        ]);
    }
}
