<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Payment untuk pelanggan, diakses memakai share_token (tanpa login).
 *
 * Sandbox simulation bisa dinyalakan lewat PAYMENT_SIMULATE=true untuk demo
 * lokal tanpa kredit Midtrans. Status tetap tersimpan di database.
 */
class ClientPaymentController extends Controller
{
    private const DUPLICATE_KEY_ERROR = 11000;

    public function charge(Request $request, MidtransService $midtrans, PaymentStateService $payments): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $validated = $request->validate([
            'method' => ['sometimes', Rule::in(['QRIS', 'GOPAY', 'SHOPEEPAY'])],
        ]);

        if ($session->isTerminal()) {
            return $this->error('SESSION_ENDED', 'Sesi sudah berakhir.', 422);
        }

        $existing = $this->activePayment((string) $session->_id, $payments);

        if ($existing) {
            return response()->json(['data' => $this->paymentPayload($existing, $existing->isPaid())]);
        }

        $amount = (int) $session->amount_idr;

        if ($amount <= 0) {
            return $this->error('INVALID_AMOUNT', 'Nominal sesi tidak valid.', 422);
        }

        $method = strtoupper($validated['method'] ?? 'QRIS');
        $simulate = (bool) config('services.midtrans.simulate');
        $orderId = $simulate
            ? 'SIM-'.Str::upper(Str::random(8))
            : 'ABC-'.Str::upper(Str::random(4)).'-'.time();
        $midtransResponse = [];

        $invoiceNumber = Counter::nextVal('invoice_number');

        try {
            $payment = Payment::create([
                'session_id' => (string) $session->_id,
                'kiosk_id' => $session->kiosk_id,
                'invoice_number' => $invoiceNumber,
                'invoice_ref' => Payment::generateInvoiceRef($invoiceNumber),
                'midtrans_order_id' => $orderId,
                'amount_idr' => $amount,
                'method' => $method,
                'status' => 'PENDING',
                'midtrans_payload' => $midtransResponse,
                'expired_at' => now()->addMinutes(15),
            ]);
        } catch (BulkWriteException $e) {
            if ($e->getCode() !== self::DUPLICATE_KEY_ERROR) {
                throw $e;
            }

            $active = $this->activePayment((string) $session->_id, $payments);

            if (! $active) {
                throw $e;
            }

            return response()->json(['data' => $this->paymentPayload($active, $active->isPaid())]);
        }

        if (! $simulate) {
            try {
                $midtransResponse = $midtrans->createCharge($orderId, $amount, $method, [
                    [
                        'id' => (string) $session->preset_id,
                        'price' => $amount,
                        'quantity' => 1,
                        'name' => 'Sesi Foto AngkasaBooth #'.$session->session_number,
                    ],
                ]);
            } catch (\Throwable $e) {
                Log::warning('Midtrans: charge failed', [
                    'order_id' => $orderId,
                    'payment_id' => (string) $payment->_id,
                    'error' => $e->getMessage(),
                ]);
                $payments->markUnsettled($payment, 'FAILED');

                return $this->error('MIDTRANS_ERROR', $e->getMessage(), 502);
            }

            $payment->update([
                'midtrans_txn_id' => $midtransResponse['transaction_id'] ?? null,
                'midtrans_payload' => $midtransResponse,
            ]);
        }

        return response()->json([
            'data' => $this->paymentPayload($payment, false, $midtransResponse),
            'message' => 'Tagihan berhasil dibuat.',
        ], 201);
    }

    public function status(Request $request, MidtransService $midtrans, PaymentStateService $payments): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $payment = Payment::forSession((string) $session->_id)->orderBy('created_at', 'desc')->first();

        if (! $payment) {
            return response()->json([
                'data' => ['has_invoice' => false, 'is_paid' => false, 'status' => 'no_invoice'],
            ]);
        }

        $midtransStatus = [];

        $shouldCheckGateway = ! config('services.midtrans.simulate')
            && $payment->status !== 'PAID'
            && Cache::add('payment-gateway-check:'.$payment->_id, true, now()->addSeconds(10));

        if ($shouldCheckGateway) {
            try {
                $midtransStatus = $midtrans->getStatus($payment->midtrans_order_id);
            } catch (\Throwable $e) {
                Log::warning('Midtrans: status check failed', [
                    'payment_id' => (string) $payment->_id,
                    'order_id' => $payment->midtrans_order_id,
                    'error' => $e->getMessage(),
                ]);

                $data = $this->paymentPayload($payment, $payment->isPaid());
                $data['gateway_error'] = true;

                return response()->json(['data' => $data]);
            }

            // Satu logika settlement dengan webhook & cancel, termasuk revive FAILED/EXPIRED.
            $payments->applyGatewayStatus($payment, $midtransStatus);
            $payment = $payment->fresh() ?? $payment;
        }

        return response()->json([
            'data' => $this->paymentPayload($payment, $payment->isPaid(), $midtransStatus),
        ]);
    }

    private function activePayment(string $sessionId, PaymentStateService $payments): ?Payment
    {
        $paid = Payment::forSession($sessionId)->where('status', 'PAID')->first();

        if ($paid) {
            return $paid;
        }

        $pending = Payment::forSession($sessionId)->where('status', 'PENDING')->first();

        // QR lokal sudah kedaluwarsa tapi webhook belum masuk — tutup agar charge ulang bisa jalan.
        if ($pending && $payments->expireStalePending($pending)) {
            return null;
        }

        return $pending;
    }

    private function paymentPayload(Payment $payment, bool $isPaid, array $gateway = []): array
    {
        $actions = $gateway['actions'] ?? $payment->midtrans_payload['actions'] ?? [];
        $qrUrl = null;
        $qrUrlV2 = null;

        foreach ($actions as $action) {
            $name = $action['name'] ?? '';

            if ($name === 'generate-qr-code') {
                $qrUrl = $action['url'] ?? null;
            }

            if ($name === 'generate-qr-code-v2') {
                $qrUrlV2 = $action['url'] ?? null;
            }
        }

        return [
            'has_invoice' => true,
            'payment_id' => (string) $payment->_id,
            'invoice_ref' => $payment->invoice_ref,
            'order_id' => $payment->midtrans_order_id,
            'status' => $payment->status,
            'is_paid' => $isPaid,
            'amount_idr' => (int) $payment->amount_idr,
            'formatted_amount' => $payment->formattedAmount(),
            'method' => $payment->method,
            'qr_string' => ($payment->midtrans_payload ?? [])['qr_string'] ?? $gateway['qr_string'] ?? null,
            'qr_url' => $qrUrl,
            'qr_url_v2' => $qrUrlV2,
            'expired_at' => $payment->expired_at?->toIso8601String(),
            'paid_at' => $payment->paid_at?->toIso8601String(),
        ];
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
