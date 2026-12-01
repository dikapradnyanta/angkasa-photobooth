<?php

namespace Tests\Feature\Webhook;

use App\Models\Payment;
use App\Models\Session;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Midtrans Webhook — AB-61
 *
 * Skenario:
 * A. Validasi payload
 *    - 400 jika field wajib kurang
 * B. Verifikasi Signature (HMAC-SHA512)
 *    - 403 jika signature tidak cocok
 * C. Payment lookup
 *    - 404 jika order_id tidak ada di DB
 * D. Cek amount dari respons gateway (amount tampering check)
 *    - 422 jika gross_amount gateway berbeda dari amount_idr di DB
 * E. Idempotensi
 *    - 200 "Already processed" tanpa perubahan apapun jika Payment sudah PAID
 * F. Settlement / capture dari gateway → PAID (body notifikasi diabaikan)
 *    - Payment status → PAID, paid_at diisi, session status → ACTIVE
 *    - Tidak update session jika sesi sudah terminal (DONE/EXPIRED/CANCELLED)
 * G. Gagal bayar (deny / cancel / expire)
 *    - deny / cancel → FAILED
 *    - expire        → EXPIRED
 * H. Endpoint bisa diakses tanpa token (public)
 */
#[Group('webhook')]
#[Group('midtrans')]
class MidtransWebhookTest extends TestCase
{
    use RefreshMongoDatabase;

    /** Key dummy untuk test; bukan key produksi. */
    private const SIGNATURE_KEY = 'Mid-server-test-signature';

    private const SERVER_KEY = 'SB-Mid-server-dummy-webhook';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.signature_key' => self::SIGNATURE_KEY,
            'services.midtrans.server_key' => self::SERVER_KEY,
        ]);
    }

    // =========================================================================
    // HELPER
    // =========================================================================

    /**
     * Hitung signature SHA-512 yang valid sesuai rumus Midtrans.
     */
    private function makeSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.self::SIGNATURE_KEY);
    }

    /**
     * Buat payload notifikasi Midtrans yang valid.
     *
     * @param  array<string,mixed>  $overrides
     */
    private function midtransPayload(Payment $payment, array $overrides = []): array
    {
        $orderId = $payment->midtrans_order_id;
        $statusCode = $overrides['status_code'] ?? '200';
        $grossAmount = (string) ($overrides['gross_amount'] ?? $payment->amount_idr);

        $base = [
            'transaction_id' => 'TXN-'.strtoupper(substr(md5(uniqid()), 0, 16)),
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $overrides['transaction_status'] ?? 'settlement',
            'fraud_status' => $overrides['fraud_status'] ?? 'accept',
            'payment_type' => 'qris',
            'signature_key' => $this->makeSignature($orderId, $statusCode, $grossAmount),
        ];

        // Override signature secara eksplisit jika diminta
        if (isset($overrides['signature_key'])) {
            $base['signature_key'] = $overrides['signature_key'];
        }

        return array_merge($base, array_diff_key($overrides, ['signature_key' => '']));
    }

    /**
     * Status transaksi otoritatif dari Midtrans API.
     *
     * @param  array<string,mixed>  $overrides
     * @return array<string,mixed>
     */
    private function gatewayStatus(Payment $payment, array $overrides = []): array
    {
        return array_merge([
            'status_code' => '200',
            'transaction_id' => 'GATEWAY-TXN-123456',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => (string) $payment->amount_idr,
        ], $overrides);
    }

    /**
     * @param  array<string,mixed>  $overrides
     */
    private function fakeGatewayStatus(Payment $payment, array $overrides = []): void
    {
        Http::fake([
            '*/v2/*/status' => Http::response($this->gatewayStatus($payment, $overrides), 200),
        ]);
    }

    // =========================================================================
    // A. VALIDASI PAYLOAD
    // =========================================================================

    #[Test]
    #[DataProvider('missingFieldProvider')]
    public function returns_400_when_required_field_is_missing(string $missingField): void
    {
        $payment = Payment::factory()->create();
        $payload = $this->midtransPayload($payment);
        unset($payload[$missingField]);

        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        $response->assertStatus(400);
    }

    public static function missingFieldProvider(): array
    {
        return [
            'missing order_id' => ['order_id'],
            'missing status_code' => ['status_code'],
            'missing gross_amount' => ['gross_amount'],
            'missing signature_key' => ['signature_key'],
        ];
    }

    // =========================================================================
    // B. VERIFIKASI SIGNATURE
    // =========================================================================

    #[Test]
    public function returns_403_when_signature_is_invalid(): void
    {
        $payment = Payment::factory()->create();
        $payload = $this->midtransPayload($payment, [
            'signature_key' => 'invalid-signature-that-does-not-match',
        ]);

        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'INVALID_SIGNATURE')
            ->assertJsonPath('error.message', 'Signature tidak valid.');
    }

    #[Test]
    public function returns_403_when_signature_uses_wrong_signature_key(): void
    {
        $payment = Payment::factory()->create();

        // Hitung signature dengan signature key yang salah
        $wrongSignature = hash('sha512',
            $payment->midtrans_order_id.'200'.$payment->amount_idr.'WRONG-KEY'
        );

        $payload = $this->midtransPayload($payment, ['signature_key' => $wrongSignature]);

        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        $response->assertStatus(403);
    }

    #[Test]
    public function accepts_signature_computed_with_signature_key(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);
        $payload = $this->midtransPayload($payment);

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJsonPath('data.status', 'processed');

        $this->assertSame('PAID', $payment->fresh()->status);
    }

    #[Test]
    public function accepts_signature_computed_with_server_key(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);
        $signature = hash('sha512',
            $payment->midtrans_order_id.'200'.$payment->amount_idr.self::SERVER_KEY
        );

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'signature_key' => $signature,
        ]))->assertOk()
            ->assertJsonPath('data.status', 'processed');

        $this->assertSame('PAID', $payment->fresh()->status);
    }

    #[Test]
    public function notification_alias_endpoint_processes_valid_notification(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/midtrans/notification', $this->midtransPayload($payment))
            ->assertOk()
            ->assertJsonPath('data.status', 'processed');

        $this->assertSame('PAID', $payment->fresh()->status);
    }

    #[Test]
    public function pending_notification_stores_latest_payload_without_changing_status(): void
    {
        $payment = Payment::factory()->create();
        $gateway = $this->gatewayStatus($payment, ['transaction_status' => 'pending']);

        Http::fake([
            '*/v2/*/status' => Http::response($gateway, 200),
        ]);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'pending',
        ]))->assertOk();

        $payment->refresh();
        $this->assertSame('PENDING', $payment->status);
        $this->assertSame('pending', $payment->midtrans_payload['transaction_status'] ?? null);
    }

    #[Test]
    public function returns_403_when_no_signing_key_is_configured(): void
    {
        config([
            'services.midtrans.signature_key' => null,
            'services.midtrans.server_key' => null,
        ]);

        $payment = Payment::factory()->create();

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'INVALID_SIGNATURE');
    }

    #[Test]
    public function rejects_unexpected_status_code_format_without_updating_payment(): void
    {
        $payment = Payment::factory()->create();
        $statusCode = 'OK';
        $grossAmount = (string) $payment->amount_idr;
        $signature = hash('sha512', $payment->midtrans_order_id.$statusCode.$grossAmount.self::SIGNATURE_KEY);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'status_code' => $statusCode,
            'signature_key' => $signature,
        ]))->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_STATUS_CODE');

        $this->assertSame('PENDING', $payment->fresh()->status);
    }

    // =========================================================================
    // C. PAYMENT LOOKUP
    // =========================================================================

    #[Test]
    public function returns_404_when_order_id_not_found(): void
    {
        // Buat payload dengan order_id yang valid secara signature,
        // tapi tidak ada di database
        $fakeOrderId = 'AB-UNKNOWNORDER';
        $statusCode = '200';
        $grossAmount = '50000';
        $signature = hash('sha512', $fakeOrderId.$statusCode.$grossAmount.self::SIGNATURE_KEY);

        $response = $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $fakeOrderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'PAYMENT_NOT_FOUND')
            ->assertJsonPath('error.message', 'Payment tidak ditemukan.');
    }

    // =========================================================================
    // D. AMOUNT TAMPERING CHECK
    // =========================================================================

    #[Test]
    public function returns_422_when_gateway_gross_amount_does_not_match(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 50000]);
        // Body & signature valid; nominal dari gateway yang tidak cocok.
        $this->fakeGatewayStatus($payment, ['gross_amount' => '1']);

        $response = $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
        ]));

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'AMOUNT_MISMATCH')
            ->assertJsonPath('error.message', 'Nominal pembayaran tidak sesuai.');

        $this->assertSame('PENDING', $payment->fresh()->status);
    }

    // =========================================================================
    // E. IDEMPOTENSI
    // =========================================================================

    #[Test]
    public function returns_200_already_processed_when_payment_already_paid(): void
    {
        $payment = Payment::factory()->paid()->create();
        $this->fakeGatewayStatus($payment);
        $payload = $this->midtransPayload($payment);

        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'already_processed')
            ->assertJsonPath('message', 'Notifikasi sudah diproses sebelumnya.');
    }

    #[Test]
    public function does_not_change_payment_when_already_paid(): void
    {
        $originalPaidAt = now()->subMinutes(10);
        $payment = Payment::factory()->paid()->create([
            'paid_at' => $originalPaidAt,
        ]);
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment));

        $payment->refresh();
        // Status dan paid_at tidak berubah
        $this->assertEquals('PAID', $payment->status);
        $this->assertEquals(
            $originalPaidAt->toDateTimeString(),
            $payment->paid_at->toDateTimeString()
        );
    }

    #[Test]
    public function idempotent_on_duplicate_notification(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);
        $payload = $this->midtransPayload($payment);

        // Kirim notifikasi pertama
        $this->postJson('/api/webhooks/midtrans', $payload)->assertStatus(200);

        // Kirim notifikasi kedua (duplikat dari Midtrans)
        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Notifikasi sudah diproses sebelumnya.');

        // Pastikan hanya ada satu perubahan (status tetap PAID, bukan double update)
        $payment->refresh();
        $this->assertEquals('PAID', $payment->status);
    }

    // =========================================================================
    // F. SETTLEMENT / CAPTURE → PAID
    // =========================================================================

    #[Test]
    public function settlement_marks_payment_as_paid(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 35000]);
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
        ]));

        $payment->refresh();
        $this->assertEquals('PAID', $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    #[Test]
    public function settlement_marks_expired_payment_as_paid(): void
    {
        $payment = Payment::factory()->expired()->create(['amount_idr' => 35000]);
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'settlement']);

        $response = $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
        ]));

        $response->assertOk()
            ->assertJsonPath('data.status', 'processed');

        $payment->refresh();
        $this->assertSame('PAID', $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    #[Test]
    public function capture_with_fraud_accept_marks_payment_as_paid(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 50000]);
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'capture', 'fraud_status' => 'accept']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
        ]));

        $payment->refresh();
        $this->assertEquals('PAID', $payment->status);
    }

    #[Test]
    public function capture_with_fraud_challenge_does_not_update_payment(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 50000]);
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'capture', 'fraud_status' => 'challenge']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]));

        $payment->refresh();
        // Status tetap PENDING karena fraud_status bukan 'accept'
        $this->assertEquals('PENDING', $payment->status);
    }

    #[Test]
    public function settlement_does_not_trust_transaction_id_from_request_body(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment, ['transaction_id' => 'GATEWAY-TXN-REAL']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_id' => 'FORGED-TXN-ID',
            'transaction_status' => 'settlement',
        ]))->assertOk();

        $payment->refresh();
        $this->assertSame('PAID', $payment->status);
        $this->assertNotSame('FORGED-TXN-ID', $payment->midtrans_txn_id);
    }

    #[Test]
    public function settlement_with_invalid_status_code_does_not_mark_payment_as_paid(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 35000]);
        $this->fakeGatewayStatus($payment, ['status_code' => '500']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
            'status_code' => '500',
        ]));

        $payment->refresh();
        $this->assertEquals('PENDING', $payment->status);
    }

    #[Test]
    public function late_expire_does_not_downgrade_paid_payment(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 35000]);
        Http::fakeSequence()
            ->push($this->gatewayStatus($payment), 200)
            ->push($this->gatewayStatus($payment, [
                'status_code' => '202',
                'transaction_status' => 'expire',
            ]), 200);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
        ]))->assertOk();

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'expire',
            'status_code' => '202',
        ]))->assertOk();

        $payment->refresh();
        $this->assertEquals('PAID', $payment->status);
    }

    #[Test]
    public function settlement_updates_related_session_status(): void
    {
        $session = Session::factory()->decorating()->create();
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'amount_idr' => $session->amount_idr,
        ]);
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
            'gross_amount' => (string) $payment->amount_idr,
        ]));

        $session->refresh();
        // Pembayaran setelah dekorasi menyelesaikan sesi
        $this->assertEquals('DONE', $session->status);
    }

    #[Test]
    public function settlement_does_not_update_terminal_session(): void
    {
        $session = Session::factory()->done()->create();
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'amount_idr' => $session->amount_idr,
        ]);
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
            'gross_amount' => (string) $payment->amount_idr,
        ]));

        $session->refresh();
        // Session DONE tidak boleh berubah
        $this->assertEquals('DONE', $session->status);
    }

    #[Test]
    public function settlement_links_payment_id_to_session(): void
    {
        $session = Session::factory()->active()->create();
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'amount_idr' => $session->amount_idr,
        ]);
        $this->fakeGatewayStatus($payment);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
            'gross_amount' => (string) $payment->amount_idr,
        ]));

        $session->refresh();
        $this->assertEquals((string) $payment->_id, (string) $session->payment_id);
        $this->assertEquals('ACTIVE', $session->status);
    }

    // =========================================================================
    // G. GAGAL BAYAR
    // =========================================================================

    #[Test]
    public function deny_marks_payment_as_failed(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'deny', 'status_code' => '202']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'deny',
            'status_code' => '202',
        ]));

        $payment->refresh();
        $this->assertEquals('FAILED', $payment->status);
    }

    #[Test]
    public function cancel_marks_payment_as_failed(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'cancel', 'status_code' => '202']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'cancel',
            'status_code' => '202',
        ]));

        $payment->refresh();
        $this->assertEquals('FAILED', $payment->status);
    }

    #[Test]
    public function expire_marks_payment_as_expired(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'expire', 'status_code' => '202']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'expire',
            'status_code' => '202',
        ]));

        $payment->refresh();
        $this->assertEquals('EXPIRED', $payment->status);
    }

    #[Test]
    public function failed_payment_does_not_store_body_notification(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment, ['transaction_status' => 'deny', 'status_code' => '202']);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'deny',
            'status_code' => '202',
        ]));

        $payment->refresh();
        $this->assertSame('FAILED', $payment->status);
        $this->assertArrayNotHasKey('signature_key', $payment->midtrans_payload ?? []);
    }

    // =========================================================================
    // H. AKSES PUBLIK (TANPA TOKEN)
    // =========================================================================

    #[Test]
    public function webhook_endpoint_is_publicly_accessible_without_auth_token(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);
        $payload = $this->midtransPayload($payment);

        // Request tanpa header Authorization apapun
        $response = $this->postJson('/api/webhooks/midtrans', $payload);

        // Endpoint bisa dijangkau (tidak 401/403 karena auth)
        $response->assertStatus(200);
    }

    #[Test]
    public function webhook_returns_ok_status_on_success(): void
    {
        $payment = Payment::factory()->create();
        $this->fakeGatewayStatus($payment);

        $response = $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment));

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'processed');
    }

    // =========================================================================
    // I. BODY NOTIFIKASI TIDAK DIPERCAYA
    // =========================================================================

    #[Test]
    public function forged_settlement_in_body_cannot_mark_payment_as_paid(): void
    {
        $payment = Payment::factory()->create(['amount_idr' => 50000]);
        $this->fakeGatewayStatus($payment, [
            'transaction_status' => 'deny',
            'status_code' => '202',
        ]);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment, [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'FORGED-TXN-ID',
        ]))->assertOk();

        $payment->refresh();
        $this->assertNotSame('PAID', $payment->status);
        $this->assertNotSame('FORGED-TXN-ID', $payment->midtrans_txn_id);
    }

    #[Test]
    public function returns_502_when_gateway_status_lookup_fails(): void
    {
        $payment = Payment::factory()->create();
        Http::fake([
            '*/v2/*/status' => Http::response(['status_message' => 'Gateway down'], 500),
        ]);

        $this->postJson('/api/webhooks/midtrans', $this->midtransPayload($payment))
            ->assertStatus(502)
            ->assertJsonPath('error.code', 'MIDTRANS_ERROR');

        $this->assertSame('PENDING', $payment->fresh()->status);
    }
}
