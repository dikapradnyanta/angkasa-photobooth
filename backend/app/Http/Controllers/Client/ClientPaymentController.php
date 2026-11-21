<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Payment;
use App\Services\MidtransApiException;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Payment untuk pelanggan, diakses memakai share_token (tanpa login).
 *
 * Sandbox simulation bisa dinyalakan lewat PAYMENT_SIMULATE=true untuk demo
 * lokal tanpa kredit Midtrans. Status tetap tersimpan di database.
 */
class ClientPaymentController extends Controller
{
    public function charge(Request $request, MidtransService $midtrans): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $validated = $request->validate([
            'method' => ['sometimes', Rule::in(Payment::METHODS)],
        ]);

        if ($session->isTerminal()) {
            return $this->error('SESSION_ENDED', 'Sesi sudah berakhir.', 422);
        }

        $paid = Payment::forSession((string) $session->_id)->where('status', 'PAID')->first();

        if ($paid) {
            return response()->json(['data' => $this->paymentPayload($paid, true)]);
        }

        $pending = Payment::forSession((string) $session->_id)->where('status', 'PENDING')->first();

        if ($pending) {
            return response()->json(['data' => $this->paymentPayload($pending, false)]);
        }

        $amount = (int) $session->amount_idr;

        if ($amount <= 0) {
            return $this->error('INVALID_AMOUNT', 'Nominal sesi tidak valid.', 422);
        }

        $method = strtoupper($validated['method'] ?? 'QRIS');
        $orderId = 'ABC-'.Str::upper(Str::random(4)).'-'.time();
        $midtransResponse = [];

        if (! config('services.midtrans.simulate')) {
            try {
                $midtransResponse = $midtrans->createCharge($orderId, $amount, $method, [
                    [
                        'id' => (string) $session->preset_id,
                        'price' => $amount,
                        'quantity' => 1,
                        'name' => 'Sesi Foto AngkasaBooth #'.$session->session_number,
                    ],
                ]);
            } catch (MidtransApiException $e) {
                return $this->error('MIDTRANS_ERROR', $e->getMessage(), 502);
            }
        } else {
            $orderId = 'SIM-'.Str::upper(Str::random(8));
        }

        $invoiceNumber = Counter::nextVal('invoice_number');
        $payment = Payment::create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => $session->kiosk_id,
            'invoice_number' => $invoiceNumber,
            'invoice_ref' => Payment::generateInvoiceRef($invoiceNumber),
            'midtrans_order_id' => $orderId,
            'midtrans_txn_id' => $midtransResponse['transaction_id'] ?? null,
            'amount_idr' => $amount,
            'method' => $method,
            'status' => 'PENDING',
            'midtrans_payload' => $midtransResponse,
            'expired_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'data' => $this->paymentPayload($payment, false, $midtransResponse),
            'message' => 'Tagihan berhasil dibuat.',
        ], 201);
    }

    public function status(Request $request, MidtransService $midtrans): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $payment = Payment::forSession((string) $session->_id)->orderBy('created_at', 'desc')->first();

        if (! $payment) {
            return response()->json([
                'data' => ['has_invoice' => false, 'is_paid' => false, 'status' => 'no_invoice'],
            ]);
        }

        $midtransStatus = [];

        if (! config('services.midtrans.simulate') && $payment->status !== 'PAID') {
            try {
                $midtransStatus = $midtrans->getStatus($payment->midtrans_order_id);
            } catch (\Throwable $e) {
                return $this->error('MIDTRANS_ERROR', $e->getMessage(), 502);
            }
        }

        return response()->json([
            'data' => $this->paymentPayload($payment, $payment->isPaid(), $midtransStatus),
        ]);
    }

    public function confirm(Request $request, MidtransService $midtrans): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');
        $payment = Payment::forSession((string) $session->_id)->where('status', 'PENDING')->first();

        if (! $payment) {
            $paid = Payment::forSession((string) $session->_id)->where('status', 'PAID')->first();

            if ($paid) {
                return response()->json(['data' => $this->paymentPayload($paid, true)]);
            }

            return $this->error('PAYMENT_NOT_FOUND', 'Tagihan aktif tidak ditemukan.', 404);
        }

        $midtransStatus = [];

        if (! config('services.midtrans.simulate')) {
            try {
                $midtransStatus = $midtrans->getStatus($payment->midtrans_order_id);
            } catch (\Throwable $e) {
                return $this->error('MIDTRANS_ERROR', $e->getMessage(), 502);
            }

            $transactionStatus = $midtransStatus['transaction_status'] ?? null;
            $fraudStatus = $midtransStatus['fraud_status'] ?? 'accept';

            if (! in_array($transactionStatus, ['capture', 'settlement'], true) || $fraudStatus !== 'accept') {
                return $this->error('PAYMENT_NOT_SETTLED', 'Pembayaran belum terkonfirmasi gateway.', 422);
            }
        }

        $payment->status = 'PAID';
        $payment->paid_at = $payment->paid_at ?? now();
        $payment->midtrans_payload = $midtransStatus ?: ($payment->midtrans_payload ?? []);
        $payment->save();

        if (! $session->isTerminal()) {
            $session->payment_id = (string) $payment->_id;
            if ($session->status === 'PENDING') {
                $session->transitionTo('ACTIVE');
            }
            $session->advanceTo('DONE');
            $session->save();
        }

        return response()->json([
            'data' => $this->paymentPayload($payment->fresh(), true, $midtransStatus),
            'message' => 'Pembayaran berhasil diverifikasi.',
        ]);
    }

    private function paymentPayload(Payment $payment, bool $isPaid, array $gateway = []): array
    {
        $actions = $gateway['actions'] ?? [];
        $qrUrl = null;

        foreach ($actions as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code') {
                $qrUrl = $action['url'] ?? null;
                break;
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
            'expired_at' => $payment->expired_at?->toIso8601String(),
            'paid_at' => $payment->paid_at?->toIso8601String(),
        ];
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
