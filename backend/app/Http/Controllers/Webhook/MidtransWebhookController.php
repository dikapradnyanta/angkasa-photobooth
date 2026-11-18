<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AssignRequestContext;
use App\Models\Payment;
use App\Models\Session;
use App\Services\AlertService;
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
    public function handle(Request $request): JsonResponse
    {
        // ── 1. Ambil & validasi field wajib dari payload ──────────────────────
        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');
        $serverKey = config('services.midtrans.server_key');

        if (! $serverKey || ! $orderId || ! $statusCode || ! $grossAmount || ! $signatureKey) {
            Log::warning('Midtrans webhook: missing required fields', [
                'has_server_key' => (bool) $serverKey,
                'has_order_id' => (bool) $orderId,
                'has_status_code' => (bool) $statusCode,
                'has_gross_amount' => (bool) $grossAmount,
                'has_signature' => (bool) $signatureKey,
            ]);

            return response()->json([
                'error' => [
                    'code' => 'MISSING_FIELDS',
                    'message' => 'Payload tidak lengkap: field wajib tidak ditemukan.',
                ],
            ], 400);
        }

        // ── 2. Verifikasi HMAC-SHA512 signature ───────────────────────────────
        // Formula resmi Midtrans: SHA512(order_id + status_code + gross_amount + server_key)
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if (! hash_equals($expected, $signatureKey)) {
            Log::warning('Midtrans webhook: invalid signature', [
                'order_id' => $orderId,
            ]);

            AlertService::notify(
                'warning',
                'webhook.invalid_signature',
                'Webhook Midtrans ditolak: signature tidak valid.',
                ['order_id' => is_string($orderId) ? $orderId : null, 'ip' => $request->ip()],
                dedupeKey: is_string($orderId) ? $orderId : 'unknown',
            );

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

        // Context log terstruktur: semua log berikutnya memuat session_id & payment_id.
        AssignRequestContext::share([
            'session_id' => $payment->session_id ? (string) $payment->session_id : null,
            'payment_id' => (string) $payment->_id,
        ]);

        // ── 4. Cek kesesuaian nominal (amount tampering check) ────────────────
        // gross_amount dari Midtrans bertipe string, cast ke int untuk perbandingan
        if ((int) $payment->amount_idr !== (int) $grossAmount) {
            Log::warning('Midtrans webhook: amount mismatch', [
                'order_id' => $orderId,
                'expected' => $payment->amount_idr,
                'received' => $grossAmount,
            ]);

            AlertService::notify(
                'error',
                'webhook.amount_mismatch',
                'Webhook Midtrans ditolak: nominal tidak sesuai (indikasi tampering).',
                [
                    'order_id' => (string) $orderId,
                    'expected' => (int) $payment->amount_idr,
                    'received' => (int) $grossAmount,
                ],
                dedupeKey: (string) $orderId,
            );

            return response()->json([
                'error' => [
                    'code' => 'AMOUNT_MISMATCH',
                    'message' => 'Nominal pembayaran tidak sesuai.',
                ],
            ], 422);
        }

        $transactionStatus = $request->input('transaction_status');
        $fraudStatus = $request->input('fraud_status', 'accept');

        // ── 5. Idempotensi: abaikan notifikasi duplikat jika sudah final ──────
        // Mencegah double-update apabila Midtrans mengirim notifikasi lebih dari sekali.
        if ($payment->status === 'PAID') {
            Log::info('Midtrans webhook: already processed (idempotent)', [
                'order_id' => $orderId,
            ]);

            return response()->json([
                'data' => ['status' => 'already_processed'],
                'message' => 'Notifikasi sudah diproses sebelumnya.',
            ]);
        }

        // ── 6. Update status berdasarkan transaction_status Midtrans ──────────
        if (in_array($transactionStatus, ['capture', 'settlement'])) {
            // Pembayaran berhasil: hanya proses jika fraud_status = accept
            if ($fraudStatus === 'accept') {
                $payment->status = 'PAID';
                $payment->midtrans_txn_id = $request->input('transaction_id') ?? $payment->midtrans_txn_id;
                $payment->midtrans_payload = $request->all();
                $payment->paid_at = $payment->paid_at ?? now();
                $payment->save();

                // Update status sesi terkait (jika belum DONE)
                $session = Session::find($payment->session_id);
                if ($session && ! $session->isTerminal()) {
                    $session->status = 'ACTIVE';  // Lanjut sesi setelah bayar
                    $session->payment_id = $payment->_id;
                    $session->save();
                }

                Log::info('Midtrans webhook: payment settled', [
                    'order_id' => $orderId,
                    'session_id' => $payment->session_id,
                ]);
            }
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'])) {
            // Pembayaran gagal / dibatalkan / kadaluarsa
            $payment->status = $transactionStatus === 'expire' ? 'EXPIRED' : 'FAILED';
            $payment->midtrans_payload = $request->all();
            $payment->save();

            Log::info('Midtrans webhook: payment failed', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'new_status' => $payment->status,
            ]);
        }

        return response()->json([
            'data' => ['status' => 'processed'],
            'message' => 'Notifikasi berhasil diproses.',
        ]);
    }
}
