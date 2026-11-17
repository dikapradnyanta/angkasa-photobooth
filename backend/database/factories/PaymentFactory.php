<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'session_id' => (string) Str::uuid(),
            'kiosk_id' => (string) Str::uuid(),
            'invoice_number' => $this->faker->unique()->numberBetween(1, 999999),
            'invoice_ref' => sprintf('INV-%s-%05d', now()->format('Ymd'), $this->faker->unique()->numberBetween(1, 99999)),
            'midtrans_order_id' => 'AB-'.strtoupper(Str::random(12)),
            'midtrans_txn_id' => null,
            'amount_idr' => $this->faker->randomElement([25000, 35000, 50000, 75000]),
            'method' => 'QRIS',
            'status' => 'PENDING',
            'midtrans_payload' => [],
            'paid_at' => null,
            'expired_at' => now()->addMinutes(15),
            'cancelled_at' => null,
            'cancel_reason' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => 'PAID',
            'midtrans_txn_id' => 'TXN-'.strtoupper(Str::random(16)),
            'paid_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(['status' => 'EXPIRED', 'expired_at' => now()->subMinutes(1)]);
    }

    public function failed(): static
    {
        return $this->state(['status' => 'FAILED']);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => 'FAILED',
            'cancelled_at' => now(),
            'cancel_reason' => 'Dibatalkan oleh admin',
        ]);
    }

    /** Tanpa invoice number (untuk test backward compat) */
    public function withoutInvoice(): static
    {
        return $this->state([
            'invoice_number' => null,
            'invoice_ref' => null,
        ]);
    }
}
