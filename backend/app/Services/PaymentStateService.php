<?php

namespace App\Services;

use App\Events\SessionStatusChanged;
use App\Models\Payment;
use App\Models\Session;
use Illuminate\Support\Facades\Log;
use MongoDB\Driver\Exception\BulkWriteException;

class PaymentStateService
{
    private const DUPLICATE_KEY_ERROR = 11000;

    /**
     * Tandai payment sebagai PAID secara atomik dan sinkronkan sesinya.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function markPaid(Payment $payment, array $attributes = []): bool
    {
        $updated = Payment::query()
            ->where('_id', $payment->getKey())
            ->where('status', 'PENDING')
            ->update(array_merge($attributes, [
                'status' => 'PAID',
                'paid_at' => now(),
            ]));

        if ($updated === 0) {
            return false;
        }

        $payment->refresh();
        $this->syncSession($payment);

        return true;
    }

    /**
     * Tandai payment sebagai FAILED/EXPIRED tanpa bisa menimpa status final.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function markUnsettled(Payment $payment, string $status, array $attributes = []): bool
    {
        if (! in_array($status, ['FAILED', 'EXPIRED'], true)) {
            return false;
        }

        $updated = Payment::query()
            ->where('_id', $payment->getKey())
            ->where('status', 'PENDING')
            ->update(array_merge($attributes, ['status' => $status]));

        if ($updated === 0) {
            return false;
        }

        $payment->refresh();

        return true;
    }

    /**
     * Tutup payment PENDING yang sudah lewat expired_at agar QR bisa diganti.
     */
    public function expireStalePending(Payment $payment): bool
    {
        if ($payment->status !== 'PENDING' || ! $payment->expired_at?->isPast()) {
            return false;
        }

        return $this->markUnsettled($payment, 'EXPIRED');
    }

    /**
     * Terapkan status gateway Midtrans ke payment secara idempoten.
     *
     * @param  array<string, mixed>  $gateway
     */
    public function applyGatewayStatus(Payment $payment, array $gateway): bool
    {
        $transactionStatus = $gateway['transaction_status'] ?? null;
        $statusCode = (string) ($gateway['status_code'] ?? '');
        $fraudStatus = $gateway['fraud_status'] ?? 'accept';

        $isSettlement = in_array($transactionStatus, ['capture', 'settlement'], true)
            && in_array($statusCode, ['200', '201'], true)
            && $fraudStatus === 'accept';

        if ($isSettlement) {
            return $this->settle($payment, $gateway);
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $status = $transactionStatus === 'expire' ? 'EXPIRED' : 'FAILED';

            return $this->markUnsettled($payment, $status, ['midtrans_payload' => $gateway]);
        }

        return false;
    }

    /**
     * Lunasi payment secara atomik, termasuk pembayaran yang sudah EXPIRED/FAILED.
     *
     * @param  array<string, mixed>  $gateway
     */
    private function settle(Payment $payment, array $gateway): bool
    {
        $other = Payment::query()
            ->where('session_id', (string) $payment->session_id)
            ->whereIn('status', ['PENDING', 'PAID'])
            ->where('_id', '!=', $payment->getKey())
            ->first();

        $context = [
            'payment_id' => (string) $payment->getKey(),
            'session_id' => (string) $payment->session_id,
            'order_id' => (string) ($payment->midtrans_order_id ?? $gateway['order_id'] ?? ''),
        ];

        if ($other?->status === 'PAID') {
            Log::error('Settlement blocked: session already has a paid payment', $context + [
                'other_payment_id' => (string) $other->getKey(),
            ]);

            return false;
        }

        if ($other) {
            $released = Payment::query()
                ->where('_id', $other->getKey())
                ->where('status', 'PENDING')
                ->update([
                    'status' => 'FAILED',
                    'cancelled_at' => now(),
                    'cancel_reason' => 'Ditimpa oleh pembayaran lain untuk sesi yang sama',
                ]);

            if ($released === 0) {
                Log::error('Settlement blocked: retry payment could not be released', $context + [
                    'other_payment_id' => (string) $other->getKey(),
                ]);

                return false;
            }

            Log::warning('Settlement released a pending retry payment', $context + [
                'other_payment_id' => (string) $other->getKey(),
            ]);
        }

        try {
            $updated = Payment::query()
                ->where('_id', $payment->getKey())
                ->whereIn('status', ['PENDING', 'EXPIRED', 'FAILED'])
                ->update([
                    'status' => 'PAID',
                    'paid_at' => now(),
                    'midtrans_txn_id' => $gateway['transaction_id'] ?? $payment->midtrans_txn_id,
                    'midtrans_payload' => $gateway,
                ]);
        } catch (BulkWriteException $e) {
            if ($e->getCode() !== self::DUPLICATE_KEY_ERROR) {
                throw $e;
            }

            Log::error('Settlement blocked by duplicate key', $context);

            return false;
        }

        if ($updated === 0) {
            return false;
        }

        $payment->refresh();
        $this->syncSession($payment);

        return true;
    }

    /**
     * Tandai payment sebagai REFUNDED.
     */
    public function refund(Payment $payment): bool
    {
        $updated = Payment::query()
            ->where('_id', $payment->getKey())
            ->where('status', 'PAID')
            ->update(['status' => 'REFUNDED']);

        if ($updated === 0) {
            return false;
        }

        $payment->refresh();

        return true;
    }

    private function syncSession(Payment $payment): void
    {
        $session = Session::find($payment->session_id);

        if (! $session) {
            Log::warning('Payment paid but session not found', ['payment_id' => (string) $payment->getKey()]);

            return;
        }

        $oldStatus = $session->status;

        // Pembayaran yang masuk setelah sesi expired/cancelled harus membuka sesi kembali,
        // kecuali kiosk sudah dipakai sesi lain — uang masuk butuh rekonsiliasi manual.
        if (in_array($oldStatus, ['EXPIRED', 'CANCELLED'], true)) {
            $conflict = Session::activeForKiosk((string) $session->kiosk_id)
                ->where('_id', '!=', $session->getKey())
                ->first();

            if ($conflict) {
                Log::error('Session reopen skipped: another active session on the same kiosk', [
                    'session_id' => (string) $session->getKey(),
                    'kiosk_id' => (string) $session->kiosk_id,
                    'payment_id' => (string) $payment->getKey(),
                    'conflicting_session_id' => (string) $conflict->getKey(),
                ]);

                return;
            }

            if ($session->canTransitionTo('ACTIVE')) {
                $session->transitionTo('ACTIVE');
                $session->booth_released_at = null;
            } else {
                $reopened = Session::query()
                    ->where('_id', $session->getKey())
                    ->where('status', $oldStatus)
                    ->update([
                        'status' => 'ACTIVE',
                        'booth_released_at' => null,
                        'started_at' => now(),
                        'phase_started_at' => now(),
                    ]);

                if ($reopened === 0) {
                    Log::warning('Session reopen after late payment skipped', [
                        'session_id' => (string) $session->getKey(),
                        'status' => $oldStatus,
                    ]);

                    return;
                }

                $session->refresh();
            }
        }

        if ($session->isTerminal()) {
            return;
        }

        $session->payment_id = (string) $payment->getKey();

        if ($oldStatus === 'PENDING') {
            $session->transitionTo('ACTIVE');
        } elseif ($oldStatus === 'DECORATING') {
            $session->transitionTo('DONE');

            // Tanpa handoff, kasir tidak bisa melepas bilik → kiosk tetap aktif selamanya.
            if (! $session->handoff_used_at) {
                $session->booth_released_at = now();
                Log::info('Booth auto-released after settlement without handoff', [
                    'session_id' => (string) $session->getKey(),
                    'payment_id' => (string) $payment->getKey(),
                ]);
            }
        }

        $session->save();

        if ($session->status !== $oldStatus) {
            SessionStatusChanged::dispatch($session, $oldStatus, $session->status);
        }
    }
}
