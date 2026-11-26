<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Controller untuk menerima notifikasi pembayaran dari Midtrans.
 *
 * Endpoint: POST /api/webhooks/midtrans
 * Akses: Public (tanpa auth middleware). Keamanan dijamin via verifikasi
 *        HMAC-SHA512 signature yang dikirim Midtrans di setiap notifikasi.
 *
 * Alur validasi:
 *   1. Validasi payload lengkap (order_id, status_code, gross_amount, signature_key)
 *   2. Verifikasi HMAC-SHA512 signature → 403 jika tidak cocok
 *   3. Cari Payment berdasarkan midtrans_order_id → 404 jika tidak ada
 *   4. Cek kesesuaian nominal (amount_idr) → 422 jika berbeda
 *   5. Idempotensi: jika sudah PAID, kembalikan 200 tanpa proses ulang
 *   6. Update status Payment dan Session sesuai transaction_status Midtrans
 *
 * Status Midtrans yang diproses:
 *   - capture / settlement + fraud_status=accept → PAID
 *   - deny / cancel                              → FAILED
 *   - expire                                     → EXPIRED
 */
class MidtransWebhookController extends Controller
{
    /**
     * Terima dan proses notifikasi Midtrans.
     */
    public function handle(Request $request, PaymentStateService $payments): JsonResponse
    {
        // ── 1. Ambil & validasi field wajib dari payload ──────────────────────
        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $receivedSignature = $request->input('signature_key');

        if (! is_string($orderId) || $orderId === '' || ! is_string($grossAmount) || $grossAmount === ''
            || ! is_string($receivedSignature) || $receivedSignature === '' || ! $statusCode) {
            Log::warning('Midtrans webhook: missing required fields');

            return response()->json([
                'error' => [
                    'code' => 'MISSING_FIELDS',
                    'message' => 'Payload tidak lengkap: field wajib tidak ditemukan.',
                ],
            ], 400);
        }

        if (! is_string($statusCode) || ! preg_match('/^\d{3}$/', $statusCode)) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_STATUS_CODE',
                    'message' => 'Format status_code tidak valid.',
                ],
            ], 400);
        }

        // ── 2. Verifikasi HMAC-SHA512 signature ───────────────────────────────
        // Notifikasi Core API bisa ditandatangani dengan Signature Secret Key maupun Server Key.
        $signingKeys = array_values(array_filter([
            config('services.midtrans.signature_key'),
            config('services.midtrans.server_key'),
        ], static fn ($key) => is_string($key) && $key !== ''));

        $signatureValid = false;

        foreach ($signingKeys as $key) {
            $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$key);

            if (hash_equals($expected, $receivedSignature)) {
                $signatureValid = true;
                break;
            }
        }

        if (! $signatureValid) {
            Log::warning('Midtrans webhook: invalid signature', [
                'order_id' => $orderId,
            ]);

            return response()->json([
                'error' => [
                    'code' => 'INVALID_SIGNATURE',
                    'message' => 'Signature tidak valid.',
                ],
            ], 403);
        }

        // ── 3. Cari Payment di database ───────────────────────────────────────
        $payment = Payment::where('midtrans_order_id', $orderId)->first();

        if (! $payment) {
            Log::warning('Midtrans webhook: payment not found', [
                'order_id' => $orderId,
            ]);

            return response()->json([
                'error' => [
                    'code' => 'PAYMENT_NOT_FOUND',
                    'message' => 'Payment tidak ditemukan.',
                ],
            ], 404);
        }

        // ── 4. Cek kesesuaian nominal (amount tampering check) ────────────────
        // gross_amount dari Midtrans bertipe string, cast ke int untuk perbandingan
        if ((int) $payment->amount_idr !== (int) $grossAmount) {
            Log::warning('Midtrans webhook: amount mismatch', [
                'order_id' => $orderId,
                'expected' => $payment->amount_idr,
                'received' => $grossAmount,
            ]);

            return response()->json([
                'error' => [
                    'code' => 'AMOUNT_MISMATCH',
                    'message' => 'Nominal pembayaran tidak sesuai.',
                ],
            ], 422);
        }

        $transactionStatus = $request->input('transaction_status');
        $fraudStatus = $request->input('fraud_status', 'accept');
        $hasSuccessCode = in_array((string) $statusCode, ['200', '201'], true);
        $isSettlement = in_array($transactionStatus, ['capture', 'settlement'], true) && $hasSuccessCode && $fraudStatus === 'accept';

        // Job expire bisa mendahului notifikasi settlement yang sebenarnya berhasil.
        if ($isSettlement && in_array($payment->status, ['EXPIRED', 'FAILED'], true)) {
            Payment::query()
                ->where('_id', $payment->getKey())
                ->where('status', $payment->status)
                ->update(['status' => 'PENDING']);

            $payment->status = 'PENDING';
        }

        // ── 5. Idempotensi: abaikan notifikasi duplikat jika sudah final ──────
        // Mencegah double-update apabila Midtrans mengirim notifikasi lebih dari sekali.
        if ($payment->status !== 'PENDING') {
            Log::info('Midtrans webhook: already processed (idempotent)', [
                'order_id' => $orderId,
                'status' => $payment->status,
            ]);

            return response()->json([
                'data' => ['status' => 'already_processed'],
                'message' => 'Notifikasi sudah diproses sebelumnya.',
            ]);
        }

        // ── 6. Update status berdasarkan transaction_status Midtrans ──────────
        if ($isSettlement) {
            $processed = $payments->markPaid($payment, [
                'midtrans_txn_id' => $request->input('transaction_id') ?? $payment->midtrans_txn_id,
                'midtrans_payload' => $request->all(),
            ]);

            if (! $processed) {
                return response()->json([
                    'data' => ['status' => 'already_processed'],
                    'message' => 'Notifikasi sudah diproses sebelumnya.',
                ]);
            }

            Log::info('Midtrans webhook: payment settled', [
                'order_id' => $orderId,
                'session_id' => $payment->session_id,
            ]);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $status = $transactionStatus === 'expire' ? 'EXPIRED' : 'FAILED';

            if (! $payments->markUnsettled($payment, $status, ['midtrans_payload' => $request->all()])) {
                return response()->json([
                    'data' => ['status' => 'already_processed'],
                    'message' => 'Notifikasi sudah diproses sebelumnya.',
                ]);
            }

            Log::info('Midtrans webhook: payment failed', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'new_status' => $status,
            ]);
        }

        return response()->json([
            'data' => ['status' => 'processed'],
            'message' => 'Notifikasi berhasil diproses.',
        ]);
    }
}
