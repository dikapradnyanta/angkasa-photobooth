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

        if ($session->isTerminal()) {
            return;
        }

        $oldStatus = $session->status;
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
