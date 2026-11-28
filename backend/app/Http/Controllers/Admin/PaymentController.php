<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Payment;
use App\Models\Session;
use App\Services\MidtransApiException;
use App\Services\MidtransService;
use App\Services\PaymentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Controller untuk manajemen pembayaran — AB-60.
 *
 * Endpoint (semua di bawah middleware auth:sanctum + role.admin):
 *   POST   /api/admin/payments/charge   — buat tagihan QRIS/e-wallet via Midtrans
 *   GET    /api/admin/payments          — list pembayaran (dengan pagination)
 *   GET    /api/admin/payments/{id}     — detail pembayaran
 *   POST   /api/admin/payments/{id}/cancel — batalkan pembayaran pending
 *   GET    /api/admin/payments/{id}/status — cek status real-time ke Midtrans
 */
class PaymentController extends Controller
{
    private const DUPLICATE_KEY_ERROR = 11000;

    /**
     * POST /api/admin/payments/charge
     *
     * Buat tagihan pembayaran baru untuk sesi tertentu.
     * Memanggil Midtrans Core API v2 /charge untuk generate QRIS string
     * atau deep-link e-wallet.
     */
    public function charge(Request $request, MidtransService $midtrans, PaymentStateService $payments): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'string'],
            'method' => ['nullable', 'string', Rule::in(Payment::METHODS)],
        ]);

        // ── 1. Cari sesi yang ingin di-charge ─────────────────────────────────
        $session = Session::find($validated['session_id']);

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'SESSION_NOT_FOUND',
                    'message' => 'Sesi tidak ditemukan.',
                ],
            ], 404);
        }

        if (! $request->user()->canAccessKiosk($session->kiosk_id ? (string) $session->kiosk_id : null)) {
            return $this->forbidden();
        }

        // ── 2. Validasi status sesi ────────────────────────────────────────────
        // Hanya sesi yang belum terminal yang boleh dibuatkan tagihan
        if ($session->isTerminal()) {
            return response()->json([
                'error' => [
                    'code' => 'SESSION_ENDED',
                    'message' => 'Sesi sudah berakhir, tidak bisa membuat tagihan baru.',
                ],
            ], 422);
        }

        // ── 3. Cek apakah sudah ada Payment PENDING untuk sesi ini ────────────
        $existingPayment = Payment::where('session_id', (string) $session->_id)
            ->where('status', 'PENDING')
            ->first();

        if ($existingPayment && ! $payments->expireStalePending($existingPayment)) {
            return response()->json([
                'error' => [
                    'code' => 'PAYMENT_ALREADY_EXISTS',
                    'message' => 'Sudah ada tagihan pembayaran yang masih aktif untuk sesi ini.',
                ],
                'data' => $existingPayment,
            ], 409);
        }

        // ── 4. Cek apakah sudah PAID (sudah dibayar) ──────────────────────────
        $paidPayment = Payment::where('session_id', (string) $session->_id)
            ->where('status', 'PAID')
            ->first();

        if ($paidPayment) {
            return response()->json([
                'error' => [
                    'code' => 'ALREADY_PAID',
                    'message' => 'Sesi ini sudah dibayar.',
                ],
                'data' => $paidPayment,
            ], 409);
        }

        // ── 5. Generate order_id unik dan panggil Midtrans ────────────────────
        $method = strtoupper($validated['method'] ?? 'QRIS');
        $orderId = 'AB-'.Str::upper(Str::random(4)).'-'.time();
        $amount = (int) $session->amount_idr;

        if ($amount <= 0) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_AMOUNT',
                    'message' => 'Nominal sesi tidak valid (harus > 0).',
                ],
            ], 422);
        }

        $itemDetails = [
            [
                'id' => (string) $session->preset_id,
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Sesi Foto AngkasaBooth #'.($session->session_number ?? ''),
            ],
        ];

        // ── 6. Simpan Payment record sebelum memanggil Midtrans ──────────────
        // Webhook bisa tiba lebih dulu daripada respons charge; tanpa row lokal,
        // uang yang masuk tidak punya tempat untuk dicatat.
        $invoiceNumber = Counter::nextVal('invoice_number');
        $invoiceRef = Payment::generateInvoiceRef($invoiceNumber);

        try {
            $payment = Payment::create([
                'session_id' => (string) $session->_id,
                'kiosk_id' => $session->kiosk_id,
                'invoice_number' => $invoiceNumber,
                'invoice_ref' => $invoiceRef,
                'midtrans_order_id' => $orderId,
                'amount_idr' => $amount,
                'method' => $method,
                'status' => 'PENDING',
                'midtrans_payload' => [],
                'expired_at' => now()->addMinutes(15),
            ]);
        } catch (BulkWriteException $e) {
            if ($e->getCode() !== self::DUPLICATE_KEY_ERROR) {
                throw $e;
            }

            return response()->json([
                'error' => [
                    'code' => 'PAYMENT_ALREADY_EXISTS',
                    'message' => 'Sudah ada tagihan pembayaran yang masih aktif untuk sesi ini.',
                ],
            ], 409);
        }

        try {
            $midtransResponse = $midtrans->createCharge($orderId, $amount, $method, $itemDetails);
        } catch (\Throwable $e) {
            $payments->markUnsettled($payment, 'FAILED');

            return response()->json([
                'error' => [
                    'code' => 'MIDTRANS_ERROR',
                    'message' => $e->getMessage(),
                    'details' => $e instanceof MidtransApiException ? $e->getResponseBody() : [],
                ],
            ], 502);
        }

        $payment->update([
            'midtrans_txn_id' => $midtransResponse['transaction_id'] ?? null,
            'midtrans_payload' => $midtransResponse,
        ]);
        $payment->refresh();

        // ── 7. Kembalikan respons dengan data pembayaran + QR/deep-link ──────
        $qrUrl = $this->extractQrUrl($midtransResponse);

        return response()->json([
            'data' => [
                'payment' => $payment,
                'payment_id' => (string) $payment->_id,
                'qr_string' => $this->extractQrString($midtransResponse),
                'qr_url' => $qrUrl,
                'qr_code_url' => $qrUrl,
                'deep_link' => $this->extractDeepLink($midtransResponse),
                'expires_at' => $payment->expired_at?->toIso8601String(),
                'expired_at' => $payment->expired_at?->toIso8601String(),
            ],
            'message' => 'Tagihan pembayaran berhasil dibuat.',
        ], 201);
    }

    /**
     * GET /api/admin/payments
     * List pembayaran dengan pagination dan filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()->orderBy('created_at', 'desc');

        if ($forbidden = $this->applyKioskScope($query, $request)) {
            return $forbidden;
        }

        // Filter: status
        if ($request->filled('status')) {
            $query->where('status', strtoupper($request->status));
        }

        // Filter: session_id
        if ($request->filled('session_id')) {
            $query->where('session_id', $request->session_id);
        }

        // Filter: method
        if ($request->filled('method')) {
            $query->where('method', strtoupper($request->method));
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $payments = $query->paginate($perPage);

        return response()->json([
            'data' => $payments->items(),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
                'last_page' => $payments->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/payments/{id}
     * Detail pembayaran berdasarkan ID.
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        return response()->json(['data' => $payment]);
    }

    /**
     * POST /api/admin/payments/{id}/cancel
     * Batalkan pembayaran yang masih PENDING.
     */
    public function cancel(string $id, Request $request, MidtransService $midtrans, PaymentStateService $payments): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        if ($payment->status !== 'PENDING') {
            return response()->json([
                'error' => [
                    'code' => 'CANNOT_CANCEL',
                    'message' => "Pembayaran dengan status '{$payment->status}' tidak bisa dibatalkan.",
                ],
            ], 422);
        }

        $gatewayStatus = null;

        try {
            $gatewayStatus = $midtrans->getStatus($payment->midtrans_order_id);
        } catch (\Throwable $e) {
            // Status check hanya informasi; cancel gateway yang akan menolak order yang sudah lunas.
            Log::warning('Midtrans status check before cancel failed', [
                'order_id' => $payment->midtrans_order_id,
                'error' => $e->getMessage(),
            ]);
        }

        if (
            $gatewayStatus !== null
            && in_array($gatewayStatus['transaction_status'] ?? null, ['capture', 'settlement'], true)
            && in_array((string) ($gatewayStatus['status_code'] ?? ''), ['200', '201'], true)
            && ($gatewayStatus['fraud_status'] ?? 'accept') === 'accept'
        ) {
            $payments->applyGatewayStatus($payment, $gatewayStatus);
            $payment->refresh();

            return response()->json([
                'data' => $payment,
                'message' => 'Pembayaran sudah lunas di Midtrans.',
            ]);
        }

        try {
            $midtrans->cancel($payment->midtrans_order_id);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => [
                    'code' => 'MIDTRANS_ERROR',
                    'message' => 'Gagal membatalkan pembayaran di Midtrans: '.$e->getMessage(),
                    'details' => $e instanceof MidtransApiException ? $e->getResponseBody() : [],
                ],
            ], $e instanceof MidtransApiException && in_array($e->getCode(), [400, 404, 409], true) ? 409 : 502);
        }

        if (! $payments->markUnsettled($payment, 'FAILED')) {
            $payment->refresh();

            return response()->json([
                'error' => [
                    'code' => 'CANNOT_CANCEL',
                    'message' => "Pembayaran dengan status '{$payment->status}' tidak bisa dibatalkan.",
                ],
            ], 422);
        }

        return response()->json([
            'data' => $payment,
            'message' => 'Pembayaran berhasil dibatalkan.',
        ]);
    }

    /**
     * GET /api/admin/payments/{id}/status
     * Cek status real-time pembayaran ke Midtrans API.
     */
    public function checkStatus(string $id, Request $request, MidtransService $midtrans, PaymentStateService $payments): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        try {
            $midtransStatus = $midtrans->getStatus($payment->midtrans_order_id);
        } catch (\Throwable $e) {
            Log::warning('Midtrans: status check failed', [
                'payment_id' => (string) $payment->_id,
                'order_id' => $payment->midtrans_order_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => [
                    'code' => 'MIDTRANS_ERROR',
                    'message' => 'Gagal mengambil status dari Midtrans: '.$e->getMessage(),
                ],
            ], 502);
        }

        // Fallback saat webhook telat: pakai logika settlement yang sama dengan webhook.
        $payments->applyGatewayStatus($payment, $midtransStatus);
        $payment = $payment->fresh() ?? $payment;

        return response()->json([
            'data' => [
                'payment' => $payment,
                'midtrans_status' => $midtransStatus,
            ],
        ]);
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function applyKioskScope($query, Request $request): ?JsonResponse
    {
        $kioskId = $request->user()->scopedKioskId();

        if ($kioskId === null) {
            return null;
        }

        $query->where('kiosk_id', $kioskId);

        return null;
    }

    private function resolvePayment(Request $request, string $id): Payment|JsonResponse
    {
        $payment = Payment::find($id);

        if (! $payment) {
            return response()->json([
                'error' => [
                    'code' => 'PAYMENT_NOT_FOUND',
                    'message' => 'Pembayaran tidak ditemukan.',
                ],
            ], 404);
        }

        if (! $request->user()->canAccessKiosk($payment->kiosk_id ? (string) $payment->kiosk_id : null)) {
            return $this->forbidden();
        }

        return $payment;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'Akses ke kiosk lain tidak diizinkan.',
            ],
        ], 403);
    }

    /**
     * Ekstrak QR string dari respons Midtrans (untuk QRIS).
     */
    private function extractQrString(array $response): ?string
    {
        // QRIS response: actions[].url (name=generate-qr-code)
        // Atau langsung di field qr_string
        return $response['qr_string'] ?? null;
    }

    /**
     * Ekstrak QR image URL dari respons Midtrans.
     */
    private function extractQrUrl(array $response): ?string
    {
        $actions = $response['actions'] ?? [];
        foreach ($actions as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code') {
                return $action['url'] ?? null;
            }
        }

        return null;
    }

    /**
     * Ekstrak deep-link URL (untuk GoPay/ShopeePay).
     */
    private function extractDeepLink(array $response): ?string
    {
        $actions = $response['actions'] ?? [];
        foreach ($actions as $action) {
            if (in_array($action['name'] ?? '', ['deeplink-redirect', 'deeplink'])) {
                return $action['url'] ?? null;
            }
        }

        return null;
    }
}
