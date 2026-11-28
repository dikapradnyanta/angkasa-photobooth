<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Session;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Invoice & Status Pembayaran — AB-14
 *
 * Skenario:
 * A. List Invoice (GET /api/admin/invoices)
 *    - Kosong, pagination, filter status/method/tanggal, search
 * B. Detail Invoice (GET /api/admin/invoices/{id})
 *    - 200 dengan data sesi, 404 tidak ditemukan
 * C. Invoice by Session (GET /api/admin/invoices/by-session/{sessionId})
 *    - Semua invoice untuk sesi, has_paid/has_pending flags, 404 session
 * D. Mark Paid (POST /api/admin/invoices/{id}/mark-paid)
 *    - PENDING → PAID, tolak ALREADY_PAID (409), tolak non-PENDING (422), 404
 * E. Cancel (POST /api/admin/invoices/{id}/cancel)
 *    - PENDING → FAILED dengan reason, tolak non-PENDING (422), 404
 * F. Invoice Auto-Generate saat Charge
 *    - invoice_number dan invoice_ref (INV-YYYYMMDD-XXXXX) otomatis dibuat
 * G. Otorisasi
 *    - Semua endpoint butuh admin auth (401)
 * H. Client Invoice (GET /api/client/session/invoice)
 *    - Status invoice terbaru untuk sesi, no_invoice jika belum ada tagihan
 */
#[Group('invoice')]
#[Group('payment')]
class InvoiceManagementTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    // =========================================================================
    // A. LIST INVOICE
    // =========================================================================

    #[Test]
    public function list_invoices_returns_empty_when_no_invoices(): void
    {
        $response = $this->getJson('/api/admin/invoices');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ])
            ->assertJson(['meta' => ['total' => 0]]);
    }

    #[Test]
    public function list_invoices_only_returns_records_with_invoice_number(): void
    {
        // Payment tanpa invoice_number tidak boleh muncul
        Payment::factory()->create(['invoice_number' => null, 'invoice_ref' => null]);

        // Payment dengan invoice_number harus muncul
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
        ]);

        $response = $this->getJson('/api/admin/invoices');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);
    }

    #[Test]
    public function list_invoices_paginates_correctly(): void
    {
        // Buat 5 invoice
        for ($i = 1; $i <= 5; $i++) {
            Payment::factory()->create([
                'invoice_number' => $i,
                'invoice_ref' => "INV-20261104-{$i}",
            ]);
        }

        $response = $this->getJson('/api/admin/invoices?per_page=2');

        $response->assertOk()
            ->assertJson([
                'meta' => [
                    'total' => 5,
                    'per_page' => 2,
                    'current_page' => 1,
                    'last_page' => 3,
                ],
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    #[Test]
    public function list_invoices_filters_by_status(): void
    {
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PAID',
        ]);
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
            'status' => 'PENDING',
        ]);
        Payment::factory()->create([
            'invoice_number' => 3,
            'invoice_ref' => 'INV-20261104-00003',
            'status' => 'FAILED',
        ]);

        $response = $this->getJson('/api/admin/invoices?status=PAID');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);

        $this->assertEquals('PAID', $response->json('data.0.status'));
    }

    #[Test]
    public function list_invoices_filters_by_method(): void
    {
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'method' => 'QRIS',
        ]);
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
            'method' => 'GOPAY',
        ]);

        $response = $this->getJson('/api/admin/invoices?method=QRIS');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);

        $this->assertEquals('QRIS', $response->json('data.0.method'));
    }

    #[Test]
    public function list_invoices_searches_by_invoice_ref(): void
    {
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
        ]);
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
        ]);

        $response = $this->getJson('/api/admin/invoices?search=00001');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);

        $this->assertStringContainsString('00001', $response->json('data.0.invoice_ref'));
    }

    #[Test]
    public function list_invoices_date_filter_matches_payments_made_early_in_wib(): void
    {
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261110-00001',
            'created_at' => Carbon::parse('2026-11-10 01:00:00', 'Asia/Jakarta')->utc(),
        ]);

        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261109-00002',
            'created_at' => Carbon::parse('2026-11-09 23:30:00', 'Asia/Jakarta')->utc(),
        ]);

        $response = $this->getJson('/api/admin/invoices?date_from=2026-11-10&date_to=2026-11-10');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.invoice_ref', 'INV-20261110-00001');
    }

    #[Test]
    public function list_invoices_response_has_formatted_fields(): void
    {
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'amount_idr' => 35000,
            'status' => 'PENDING',
        ]);

        $response = $this->getJson('/api/admin/invoices');

        $response->assertOk();

        $item = $response->json('data.0');
        $this->assertArrayHasKey('formatted_amount', $item);
        $this->assertArrayHasKey('is_paid', $item);
        $this->assertArrayHasKey('is_cancellable', $item);
        $this->assertArrayHasKey('is_final', $item);
        $this->assertEquals('Rp 35.000', $item['formatted_amount']);
        $this->assertFalse($item['is_paid']);
        $this->assertTrue($item['is_cancellable']);
    }

    // =========================================================================
    // B. DETAIL INVOICE
    // =========================================================================

    #[Test]
    public function show_invoice_returns_data_with_session(): void
    {
        $session = Session::factory()->active()->create();
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'amount_idr' => 50000,
        ]);

        $response = $this->getJson("/api/admin/invoices/{$payment->_id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'invoice',
                    'session' => ['id', 'session_number', 'status'],
                ],
            ]);

        // Verifikasi session id yang dikembalikan cocok
        $this->assertEquals((string) $session->_id, $response->json('data.session.id'));
        // Verifikasi invoice_ref yang dikembalikan benar
        $this->assertEquals('INV-20261104-00001', $response->json('data.invoice.invoice_ref'));
    }

    #[Test]
    public function show_invoice_returns_null_session_when_session_missing(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => 'non-existent-session-id',
        ]);

        $response = $this->getJson("/api/admin/invoices/{$payment->_id}");

        $response->assertOk();
        $this->assertNull($response->json('data.session'));
    }

    #[Test]
    public function show_invoice_returns_404_when_not_found(): void
    {
        $response = $this->getJson('/api/admin/invoices/non-existent-id');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'INVOICE_NOT_FOUND'],
            ]);
    }

    // =========================================================================
    // C. INVOICE BY SESSION
    // =========================================================================

    #[Test]
    public function by_session_returns_all_invoices_for_session(): void
    {
        $session = Session::factory()->active()->create();
        $other = Session::factory()->active()->create();

        // 2 invoice untuk session utama
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
        ]);

        // 1 invoice untuk session lain — tidak boleh muncul
        Payment::factory()->create([
            'invoice_number' => 3,
            'invoice_ref' => 'INV-20261104-00003',
            'session_id' => (string) $other->_id,
        ]);

        $response = $this->getJson("/api/admin/invoices/by-session/{$session->_id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'session',
                    'invoices',
                    'has_paid',
                    'has_pending',
                    'total_paid_idr',
                ],
            ]);

        $this->assertCount(2, $response->json('data.invoices'));
        $this->assertTrue($response->json('data.has_paid'));
        $this->assertTrue($response->json('data.has_pending'));
    }

    #[Test]
    public function by_session_has_paid_false_when_no_paid_invoice(): void
    {
        $session = Session::factory()->active()->create();
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $response = $this->getJson("/api/admin/invoices/by-session/{$session->_id}");

        $response->assertOk();
        $this->assertFalse($response->json('data.has_paid'));
        $this->assertTrue($response->json('data.has_pending'));
    }

    #[Test]
    public function by_session_returns_404_when_session_not_found(): void
    {
        $response = $this->getJson('/api/admin/invoices/by-session/non-existent-session');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function by_session_calculates_total_paid_correctly(): void
    {
        $session = Session::factory()->active()->create();

        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
            'amount_idr' => 35000,
        ]);
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
            'amount_idr' => 15000,
        ]);
        Payment::factory()->create([
            'invoice_number' => 3,
            'invoice_ref' => 'INV-20261104-00003',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING', // tidak dihitung
            'amount_idr' => 50000,
        ]);

        $response = $this->getJson("/api/admin/invoices/by-session/{$session->_id}");

        $response->assertOk();
        $this->assertEquals(50000, $response->json('data.total_paid_idr'));
    }

    // =========================================================================
    // D. MARK PAID
    // =========================================================================

    #[Test]
    public function mark_paid_changes_status_from_pending_to_paid(): void
    {
        $session = Session::factory()->active()->create();
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
            'method' => 'PENDING',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $response->assertOk()
            ->assertJson([
                'data' => ['status' => 'PAID', 'method' => 'CASH'],
                'message' => 'Invoice berhasil ditandai sebagai PAID.',
            ]);

        $this->assertEquals('PAID', Payment::find($payment->_id)->status);
    }

    #[Test]
    public function mark_paid_sets_paid_at_timestamp(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PENDING',
        ]);

        $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $updated = Payment::find($payment->_id);
        $this->assertNotNull($updated->paid_at);
    }

    #[Test]
    public function mark_paid_returns_409_when_already_paid(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PAID',
            'paid_at' => now(),
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $response->assertStatus(409)
            ->assertJson([
                'error' => ['code' => 'ALREADY_PAID'],
            ]);
    }

    #[Test]
    public function mark_paid_returns_422_for_failed_invoice(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'FAILED',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'CANNOT_UPDATE'],
            ]);
    }

    #[Test]
    public function mark_paid_returns_422_for_expired_invoice(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'EXPIRED',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'CANNOT_UPDATE'],
            ]);
    }

    #[Test]
    public function mark_paid_returns_404_when_not_found(): void
    {
        $response = $this->postJson('/api/admin/invoices/non-existent-id/mark-paid');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'INVOICE_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function refund_marks_paid_invoice_as_refunded_and_writes_audit_log(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PAID',
            'paid_at' => now(),
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/refund");

        $response->assertOk()
            ->assertJson([
                'data' => ['status' => 'REFUNDED'],
                'message' => 'Invoice berhasil di-refund.',
            ]);

        $this->assertEquals('REFUNDED', $payment->fresh()->status);

        $auditLog = AuditLog::forAction('invoice.refund')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame((string) $this->admin->_id, $auditLog->admin_user_id);
        $this->assertSame('Invoice', $auditLog->resource_type);
        $this->assertSame((string) $payment->_id, $auditLog->resource_id);
        $this->assertSame(['status' => 'PAID'], $auditLog->changes['before']);
        $this->assertSame(['status' => 'REFUNDED'], $auditLog->changes['after']);
    }

    #[Test]
    public function refund_returns_409_when_invoice_already_refunded(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'REFUNDED',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/refund");

        $response->assertStatus(409)
            ->assertJson([
                'error' => ['code' => 'ALREADY_REFUNDED'],
            ]);
    }

    #[Test]
    public function refund_returns_422_for_unpaid_invoice(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PENDING',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/refund");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'CANNOT_REFUND'],
            ]);
    }

    #[Test]
    public function refund_returns_404_when_not_found(): void
    {
        $response = $this->postJson('/api/admin/invoices/non-existent-id/refund');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'INVOICE_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function mark_paid_updates_session_status_to_active(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        $this->postJson("/api/admin/invoices/{$payment->_id}/mark-paid");

        $updatedSession = Session::find($session->_id);
        $this->assertEquals('ACTIVE', $updatedSession->status);
    }

    // =========================================================================
    // E. CANCEL INVOICE
    // =========================================================================

    #[Test]
    public function cancel_changes_status_from_pending_to_failed(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PENDING',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/cancel", [
            'reason' => 'Pembatalan oleh admin tes',
        ]);

        $response->assertOk()
            ->assertJson([
                'data' => ['status' => 'FAILED'],
                'message' => 'Invoice berhasil dibatalkan.',
            ]);

        $updated = Payment::find($payment->_id);
        $this->assertEquals('FAILED', $updated->status);
        $this->assertEquals('Pembatalan oleh admin tes', $updated->cancel_reason);
    }

    #[Test]
    public function cancel_uses_default_reason_when_none_provided(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PENDING',
        ]);

        $this->postJson("/api/admin/invoices/{$payment->_id}/cancel");

        $updated = Payment::find($payment->_id);
        $this->assertEquals('Dibatalkan oleh admin', $updated->cancel_reason);
    }

    #[Test]
    public function cancel_sets_cancelled_at_timestamp(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PENDING',
        ]);

        $this->postJson("/api/admin/invoices/{$payment->_id}/cancel");

        $updated = Payment::find($payment->_id);
        $this->assertNotNull($updated->cancelled_at);
    }

    #[Test]
    public function cancel_returns_422_for_paid_invoice(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'PAID',
            'paid_at' => now(),
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/cancel");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'CANNOT_CANCEL'],
            ]);
    }

    #[Test]
    public function cancel_returns_422_for_failed_invoice(): void
    {
        $payment = Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'status' => 'FAILED',
        ]);

        $response = $this->postJson("/api/admin/invoices/{$payment->_id}/cancel");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'CANNOT_CANCEL'],
            ]);
    }

    #[Test]
    public function cancel_returns_404_when_not_found(): void
    {
        $response = $this->postJson('/api/admin/invoices/non-existent-id/cancel');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'INVOICE_NOT_FOUND'],
            ]);
    }

    // =========================================================================
    // F. INVOICE AUTO-GENERATE (MODEL & HELPER)
    // =========================================================================

    #[Test]
    public function generate_invoice_ref_formats_correctly(): void
    {
        // Format yang diharapkan: INV-YYYYMMDD-XXXXX
        $date = Carbon::now('Asia/Jakarta')->format('Ymd');
        $ref = Payment::generateInvoiceRef(42);

        $this->assertEquals("INV-{$date}-00042", $ref);
    }

    #[Test]
    public function generate_invoice_ref_uses_wib_date_across_utc_boundary(): void
    {
        $this->travelTo(Carbon::parse('2026-11-28 20:00:00', 'UTC'));

        $this->assertSame('INV-20261129-00042', Payment::generateInvoiceRef(42));
    }

    #[Test]
    public function generate_invoice_ref_zero_pads_number(): void
    {
        $date = Carbon::now('Asia/Jakarta')->format('Ymd');

        $this->assertEquals("INV-{$date}-00001", Payment::generateInvoiceRef(1));
        $this->assertEquals("INV-{$date}-00100", Payment::generateInvoiceRef(100));
        $this->assertEquals("INV-{$date}-99999", Payment::generateInvoiceRef(99999));
    }

    #[Test]
    public function is_cancellable_returns_true_only_for_pending(): void
    {
        $pending = Payment::factory()->make(['status' => 'PENDING']);
        $paid = Payment::factory()->make(['status' => 'PAID']);
        $failed = Payment::factory()->make(['status' => 'FAILED']);
        $expired = Payment::factory()->make(['status' => 'EXPIRED']);
        $refunded = Payment::factory()->make(['status' => 'REFUNDED']);

        $this->assertTrue($pending->isCancellable());
        $this->assertFalse($paid->isCancellable());
        $this->assertFalse($failed->isCancellable());
        $this->assertFalse($expired->isCancellable());
        $this->assertFalse($refunded->isCancellable());
    }

    #[Test]
    public function is_final_returns_true_for_paid_and_refunded(): void
    {
        $paid = Payment::factory()->make(['status' => 'PAID']);
        $refunded = Payment::factory()->make(['status' => 'REFUNDED']);
        $pending = Payment::factory()->make(['status' => 'PENDING']);
        $failed = Payment::factory()->make(['status' => 'FAILED']);

        $this->assertTrue($paid->isFinal());
        $this->assertTrue($refunded->isFinal());
        $this->assertFalse($pending->isFinal());
        $this->assertFalse($failed->isFinal());
    }

    #[Test]
    public function formatted_amount_returns_rupiah_string(): void
    {
        $payment = Payment::factory()->make(['amount_idr' => 35000]);

        $this->assertEquals('Rp 35.000', $payment->formattedAmount());
    }

    // =========================================================================
    // G. OTORISASI — SEMUA BUTUH ADMIN AUTH
    // =========================================================================

    #[Test]
    public function all_invoice_endpoints_require_authentication(): void
    {
        // Logout admin
        $this->app['auth']->forgetGuards();

        $endpoints = [
            ['GET', '/api/admin/invoices'],
            ['GET', '/api/admin/invoices/some-id'],
            ['GET', '/api/admin/invoices/by-session/some-session'],
            ['POST', '/api/admin/invoices/some-id/mark-paid'],
            ['POST', '/api/admin/invoices/some-id/refund'],
            ['POST', '/api/admin/invoices/some-id/cancel'],
        ];

        foreach ($endpoints as [$method, $url]) {
            $response = $this->json($method, $url, [], ['Accept' => 'application/json']);
            $this->assertEquals(401, $response->status(), "Expected 401 for {$method} {$url}");
        }
    }

    // =========================================================================
    // H. CLIENT INVOICE ENDPOINT
    // =========================================================================

    #[Test]
    public function client_can_check_invoice_status_via_share_token(): void
    {
        $session = Session::factory()->active()->create();
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
            'amount_idr' => 35000,
            'method' => 'QRIS',
        ]);

        $response = $this->withClientToken($session)
            ->getJson('/api/client/session/invoice');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'has_invoice',
                    'invoice_ref',
                    'status',
                    'amount_idr',
                    'formatted_amount',
                    'method',
                    'is_paid',
                ],
            ]);

        $data = $response->json('data');
        $this->assertTrue($data['has_invoice']);
        $this->assertEquals('INV-20261104-00001', $data['invoice_ref']);
        $this->assertEquals('PENDING', $data['status']);
        $this->assertFalse($data['is_paid']);
        $this->assertEquals('Rp 35.000', $data['formatted_amount']);
    }

    #[Test]
    public function client_gets_no_invoice_response_when_no_payment_exists(): void
    {
        $session = Session::factory()->active()->create();

        $response = $this->withClientToken($session)
            ->getJson('/api/client/session/invoice');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'has_invoice' => false,
                    'status' => 'no_invoice',
                ],
            ]);
    }

    #[Test]
    public function client_prioritizes_paid_invoice_over_pending(): void
    {
        $session = Session::factory()->active()->create();

        // PENDING dulu dibuat
        Payment::factory()->create([
            'invoice_number' => 1,
            'invoice_ref' => 'INV-20261104-00001',
            'session_id' => (string) $session->_id,
            'status' => 'PENDING',
        ]);

        // PAID dibuat lebih baru
        Payment::factory()->create([
            'invoice_number' => 2,
            'invoice_ref' => 'INV-20261104-00002',
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
            'paid_at' => now(),
        ]);

        $response = $this->withClientToken($session)
            ->getJson('/api/client/session/invoice');

        $response->assertOk();
        // Harus mengembalikan yang PAID
        $this->assertEquals('PAID', $response->json('data.status'));
        $this->assertEquals('INV-20261104-00002', $response->json('data.invoice_ref'));
    }

    #[Test]
    public function client_invoice_requires_valid_share_token(): void
    {
        $response = $this->withHeaders(['X-Client-Token' => 'invalid-token'])
            ->getJson('/api/client/session/invoice');

        // 403 — token tidak valid
        $response->assertForbidden();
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
     * Buat request dengan client.token middleware ter-inject (simulasi share_token).
     * Gunakan X-Client-Token header yang dibaca EnsureClientToken middleware.
     */
    private function withClientToken(Session $session): static
    {
        return $this->withHeaders([
            'X-Client-Token' => $session->share_token,
        ]);
    }
}
