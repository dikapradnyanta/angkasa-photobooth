<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Session;
use App\Services\AuditLogger;
use App\Services\PaymentStateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MongoDB\BSON\UTCDateTime;

/**
 * Controller untuk manajemen invoice & status pembayaran — AB-14.
 *
 * Invoice di AngkasaBooth = Payment record yang diperkaya dengan
 * invoice_number dan invoice_ref (format INV-YYYYMMDD-XXXXX).
 *
 * Endpoint (semua di bawah middleware auth:sanctum + role.admin):
 *   GET    /api/admin/invoices              — list invoice (pagination + filter)
 *   GET    /api/admin/invoices/{id}         — detail invoice lengkap
 *   GET    /api/admin/invoices/by-session/{sessionId} — invoice untuk sesi tertentu
 *   POST   /api/admin/invoices/{id}/mark-paid — tandai manual sebagai PAID (untuk CASH)
 *   POST   /api/admin/invoices/{id}/refund   — refund invoice yang sudah PAID
 *   POST   /api/admin/invoices/{id}/cancel    — batalkan invoice PENDING
 */
class InvoiceController extends Controller
{
    /**
     * GET /api/admin/invoices
     * List invoice dengan pagination, filter, dan pencarian.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::query()
            ->whereNotNull('invoice_number')
            ->orderBy('created_at', 'desc');

        if ($forbidden = $this->applyKioskScope($query, $request)) {
            return $forbidden;
        }

        // Filter: status
        if ($request->filled('status')) {
            $query->where('status', strtoupper($request->status));
        } else {
            $query->whereNull('cancelled_at');
        }

        // Filter: method
        if ($request->filled('method')) {
            $query->where('method', strtoupper($request->method));
        }

        // Filter: tanggal (range) — WIB dikonversi ke UTC sebelum query BSON date
        if ($request->filled('date_from')) {
            $from = Carbon::parse((string) $request->input('date_from'), 'Asia/Jakarta')->startOfDay()->utc();
            $query->where('created_at', '>=', new UTCDateTime($from->getTimestampMs()));
        }
        if ($request->filled('date_to')) {
            $to = Carbon::parse((string) $request->input('date_to'), 'Asia/Jakarta')->endOfDay()->utc();
            $query->where('created_at', '<=', new UTCDateTime($to->getTimestampMs()));
        }

        // Search: invoice_ref atau midtrans_order_id
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_ref', 'like', "%{$search}%")
                    ->orWhere('midtrans_order_id', 'like', "%{$search}%");
            });
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $invoices = $query->paginate($perPage);

        // Tambah field formatted ke setiap invoice
        $items = collect($invoices->items())->map(fn (Payment $p) => $this->formatInvoice($p));

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
                'last_page' => $invoices->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/invoices/{id}
     * Detail invoice lengkap beserta data sesi terkait.
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        // Ambil data sesi terkait
        $session = Session::find($payment->session_id);

        return response()->json([
            'data' => [
                'invoice' => $this->formatInvoice($payment),
                'session' => $session ? [
                    'id' => (string) $session->_id,
                    'session_number' => $session->session_number,
                    'status' => $session->status,
                    'kiosk_id' => $session->kiosk_id,
                    'preset_id' => $session->preset_id,
                    'photo_count' => $session->photoCount(),
                ] : null,
            ],
        ]);
    }

    /**
     * GET /api/admin/invoices/by-session/{sessionId}
     * Ambil semua invoice (payment) untuk sesi tertentu.
     */
    public function bySession(string $sessionId, Request $request): JsonResponse
    {
        $session = Session::find($sessionId);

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

        $payments = Payment::forSession($sessionId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (Payment $p) => $this->formatInvoice($p));

        return response()->json([
            'data' => [
                'session' => [
                    'id' => (string) $session->_id,
                    'status' => $session->status,
                ],
                'invoices' => $payments,
                'has_paid' => $payments->contains('status', 'PAID'),
                'has_pending' => $payments->contains('status', 'PENDING'),
                'total_paid_idr' => $payments->where('status', 'PAID')->sum('amount_idr'),
            ],
        ]);
    }

    /**
     * POST /api/admin/invoices/{id}/mark-paid
     * Tandai pembayaran sebagai PAID secara manual (untuk metode CASH).
     */
    public function markPaid(string $id, Request $request, PaymentStateService $payments): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        if ($payment->isPaid()) {
            return response()->json([
                'error' => [
                    'code' => 'ALREADY_PAID',
                    'message' => 'Invoice sudah berstatus PAID.',
                ],
            ], 409);
        }

        if (! $payment->isCancellable()) {
            return response()->json([
                'error' => [
                    'code' => 'CANNOT_UPDATE',
                    'message' => "Invoice dengan status '{$payment->status}' tidak bisa ditandai sebagai PAID.",
                ],
            ], 422);
        }

        if (! $payments->markPaid($payment, [
            'method' => $payment->method === 'PENDING' ? 'CASH' : $payment->method,
        ])) {
            $payment->refresh();

            return response()->json([
                'error' => [
                    'code' => 'CANNOT_UPDATE',
                    'message' => "Invoice tidak bisa ditandai sebagai PAID karena statusnya sudah berubah menjadi '{$payment->status}'.",
                ],
            ], 409);
        }

        return response()->json([
            'data' => $this->formatInvoice($payment),
            'message' => 'Invoice berhasil ditandai sebagai PAID.',
        ]);
    }

    /**
     * POST /api/admin/invoices/{id}/refund
     * Refund invoice yang sudah PAID.
     */
    public function refund(string $id, Request $request, PaymentStateService $payments): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        if ($payment->status === 'REFUNDED') {
            return response()->json([
                'error' => [
                    'code' => 'ALREADY_REFUNDED',
                    'message' => 'Invoice sudah di-refund.',
                ],
            ], 409);
        }

        if (! $payment->isPaid()) {
            return response()->json([
                'error' => [
                    'code' => 'CANNOT_REFUND',
                    'message' => "Invoice dengan status '{$payment->status}' tidak bisa di-refund.",
                ],
            ], 422);
        }

        if (! $payments->refund($payment)) {
            return response()->json([
                'error' => [
                    'code' => 'CANNOT_REFUND',
                    'message' => 'Refund gagal diproses.',
                ],
            ], 422);
        }

        AuditLogger::record(
            $request,
            'invoice.refund',
            'Invoice',
            (string) $payment->_id,
            ['status' => 'PAID'],
            ['status' => 'REFUNDED'],
        );

        return response()->json([
            'data' => $this->formatInvoice($payment),
            'message' => 'Invoice berhasil di-refund.',
        ]);
    }

    /**
     * POST /api/admin/invoices/{id}/cancel
     * Batalkan invoice yang masih PENDING.
     */
    public function cancel(string $id, Request $request, PaymentStateService $payments): JsonResponse
    {
        $payment = $this->resolvePayment($request, $id);

        if ($payment instanceof JsonResponse) {
            return $payment;
        }

        if (! $payment->isCancellable()) {
            return response()->json([
                'error' => [
                    'code' => 'CANNOT_CANCEL',
                    'message' => "Invoice dengan status '{$payment->status}' tidak bisa dibatalkan.",
                ],
            ], 422);
        }

        if (! $payments->markUnsettled($payment, 'FAILED', [
            'cancelled_at' => now(),
            'cancel_reason' => $request->input('reason', 'Dibatalkan oleh admin'),
        ])) {
            $payment->refresh();

            return response()->json([
                'error' => [
                    'code' => 'CANNOT_CANCEL',
                    'message' => "Invoice tidak bisa dibatalkan karena statusnya sudah berubah menjadi '{$payment->status}'.",
                ],
            ], 409);
        }

        return response()->json([
            'data' => $this->formatInvoice($payment),
            'message' => 'Invoice berhasil dibatalkan.',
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
                    'code' => 'INVOICE_NOT_FOUND',
                    'message' => 'Invoice tidak ditemukan.',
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
     * Format Payment menjadi response invoice yang lengkap.
     */
    private function formatInvoice(Payment $payment): array
    {
        $data = $payment->toArray();
        $data['formatted_amount'] = $payment->formattedAmount();
        $data['is_paid'] = $payment->isPaid();
        $data['is_cancellable'] = $payment->isCancellable();
        $data['is_final'] = $payment->isFinal();

        return $data;
    }
}
