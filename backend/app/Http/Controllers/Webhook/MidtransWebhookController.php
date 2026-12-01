<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\MidtransService;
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
 *   4. Ambil status dari Midtrans API → 502 jika gagal
 *   5. Cek nominal dari respons gateway (bukan body notifikasi) → 422 jika beda
 *   6. Terapkan status gateway via PaymentStateService (idempoten)
 *
 * Status Midtrans yang diproses (dari respons gateway, bukan body notifikasi):
 *   - capture / settlement + fraud_status=accept → PAID
 *   - deny / cancel                              → FAILED
 *   - expire                                     → EXPIRED
 */
class MidtransWebhookController extends Controller
{
    /**
     * Terima dan proses notifikasi Midtrans.
     */
    public function handle(Request $request, PaymentStateService $payments, MidtransService $midtrans): JsonResponse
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

        // ── 4. Ambil status otoritatif dari Midtrans ──────────────────────────
        // Body notifikasi hanya dipakai untuk verifikasi signature; status final
        // (status transaksi, fraud, nominal, transaction_id) berasal dari gateway.
        try {
            $gateway = $midtrans->getStatus($orderId);
        } catch (\Throwable $e) {
            Log::error('Midtrans webhook: status lookup failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => [
                    'code' => 'MIDTRANS_ERROR',
                    'message' => 'Gagal mengambil status dari Midtrans: '.$e->getMessage(),
                ],
            ], 502);
        }

        // ── 5. Cek kesesuaian nominal dari respons gateway ────────────────────
        $gatewayAmount = $gateway['gross_amount'] ?? null;
        if (! is_scalar($gatewayAmount) || (int) $payment->amount_idr !== (int) $gatewayAmount) {
            Log::warning('Midtrans webhook: amount mismatch', [
                'order_id' => $orderId,
                'expected' => $payment->amount_idr,
                'received' => $gatewayAmount,
            ]);

            return response()->json([
                'error' => [
                    'code' => 'AMOUNT_MISMATCH',
                    'message' => 'Nominal pembayaran tidak sesuai.',
                ],
            ], 422);
        }

        // ── 6. Terapkan status gateway (termasuk idempotensi & revive) ────────
        if (! $payments->applyGatewayStatus($payment, $gateway)) {
            // Status pending/challenge tidak mengubah status payment, tapi payload terbaru tetap disimpan.
            if (! $payment->isFinal()) {
                Payment::query()
                    ->where('_id', $payment->getKey())
                    ->where('status', 'PENDING')
                    ->update(['midtrans_payload' => $gateway]);
            }

            Log::info('Midtrans webhook: already processed (idempotent)', [
                'order_id' => $orderId,
                'status' => $payment->status,
            ]);

            return response()->json([
                'data' => ['status' => 'already_processed'],
                'message' => 'Notifikasi sudah diproses sebelumnya.',
            ]);
        }

        Log::info('Midtrans webhook: gateway status applied', [
            'order_id' => $orderId,
            'transaction_status' => $gateway['transaction_status'] ?? null,
            'session_id' => $payment->session_id,
        ]);

        return response()->json([
            'data' => ['status' => 'processed'],
            'message' => 'Notifikasi berhasil diproses.',
        ]);
    }
}
