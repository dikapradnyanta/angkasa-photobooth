<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller untuk client mengecek status pembayaran sesi mereka.
 *
 * Diakses via share_token (middleware client.token).
 * Client hanya bisa melihat invoice milik sesi mereka sendiri.
 *
 * Endpoint:
 *   GET /api/client/session/invoice — status invoice terkini untuk sesi client
 */
class ClientInvoiceController extends Controller
{
    /**
     * GET /api/client/session/invoice
     *
     * Kembalikan status invoice terbaru untuk sesi client.
     * Jika belum ada payment, kembalikan data kosong dengan status "no_invoice".
     */
    public function show(Request $request): JsonResponse
    {
        $session = $request->attributes->get('client_session') ?? $request->input('client_session');

        // Cari payment PAID dulu, kalau tidak ada ambil yang terbaru
        $paidPayment = Payment::forSession((string) $session->_id)
            ->where('status', 'PAID')
            ->orderBy('paid_at', 'desc')
            ->first();

        $payment = $paidPayment ?? Payment::forSession((string) $session->_id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $payment) {
            return response()->json([
                'data' => [
                    'has_invoice' => false,
                    'status' => 'no_invoice',
                    'message' => 'Belum ada tagihan pembayaran untuk sesi ini.',
                ],
            ]);
        }

        return response()->json([
            'data' => [
                'has_invoice' => true,
                'invoice_ref' => $payment->invoice_ref,
                'status' => $payment->status,
                'amount_idr' => $payment->amount_idr,
                'formatted_amount' => $payment->formattedAmount(),
                'method' => $payment->method,
                'is_paid' => $payment->isPaid(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'expired_at' => $payment->expired_at?->toIso8601String(),
                'created_at' => $payment->created_at?->toIso8601String(),
            ],
        ]);
    }
}
