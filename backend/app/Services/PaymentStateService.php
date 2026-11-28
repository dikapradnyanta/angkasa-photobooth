<?php

namespace App\Services;

use App\Events\SessionStatusChanged;
use App\Models\Payment;
use App\Models\Session;
use Illuminate\Support\Facades\Log;

class PaymentStateService
{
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
            // Expire job bisa mendahului notifikasi settlement yang sebenarnya berhasil.
            if (in_array($payment->status, ['EXPIRED', 'FAILED'], true)) {
                Payment::query()
                    ->where('_id', $payment->getKey())
                    ->where('status', $payment->status)
                    ->update(['status' => 'PENDING']);

                $payment->refresh();
            }

            return $this->markPaid($payment, [
                'midtrans_txn_id' => $gateway['transaction_id'] ?? $payment->midtrans_txn_id,
                'midtrans_payload' => $gateway,
            ]);
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $status = $transactionStatus === 'expire' ? 'EXPIRED' : 'FAILED';

            return $this->markUnsettled($payment, $status, ['midtrans_payload' => $gateway]);
        }

        return false;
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

        // Pembayaran yang masuk setelah sesi expired/cancelled harus membuka sesi kembali.
        if (in_array($oldStatus, ['EXPIRED', 'CANCELLED'], true)) {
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
        }

        $session->save();

        if ($session->status !== $oldStatus) {
            SessionStatusChanged::dispatch($session, $oldStatus, $session->status);
        }
    }
}
