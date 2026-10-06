<?php

namespace Database\Factories;

use App\Models\Session;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory untuk Session — digunakan di tests.
 *
 * @extends Factory<Session>
 */
class SessionFactory extends Factory
{
    protected $model = Session::class;

    public function definition(): array
    {
        return [
            'kiosk_id'        => (string) Str::uuid(),
            'preset_id'       => (string) Str::uuid(),
            'share_token'     => Str::random(32),
            'status'          => 'ACTIVE',
            'amount_idr'      => $this->faker->numberBetween(25000, 100000),
            'photos'          => [],
            'decoration_data' => [],
        ];
    }

    /**
     * State: sesi aktif yang bisa didekorasi.
     */
    public function active(): static
    {
        return $this->state(['status' => 'ACTIVE']);
    }

    /**
     * State: sesi dalam proses dekorasi.
     */
    public function decorating(): static
    {
        return $this->state(['status' => 'DECORATING']);
    }

    /**
     * State: sesi sudah selesai.
     */
    public function done(): static
    {
        return $this->state(['status' => 'DONE']);
    }

    /**
     * State: sesi expired.
     */
    public function expired(): static
    {
        return $this->state(['status' => 'EXPIRED']);
    }

    /**
     * State: sesi dibatalkan.
     */
    public function cancelled(): static
    {
        return $this->state(['status' => 'CANCELLED']);
    }

    /**
     * State: dengan share_token yang sudah diketahui (untuk test spesifik).
     */
    public function withToken(string $token): static
    {
        return $this->state(['share_token' => $token]);
    }
}
