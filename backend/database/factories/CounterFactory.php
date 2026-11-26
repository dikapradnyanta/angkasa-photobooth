<?php

namespace Database\Factories;

use App\Models\Counter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Counter> */
class CounterFactory extends Factory
{
    protected $model = Counter::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement(['session_number', 'payment_number']),
            'seq' => $this->faker->numberBetween(1, 9999),
        ];
    }

    public function forSession(): static
    {
        return $this->state(['name' => 'session_number', 'seq' => 0]);
    }

    public function forPayment(): static
    {
        return $this->state(['name' => 'payment_number', 'seq' => 0]);
    }
}
