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
            'session_number' => $this->faker->unique()->numberBetween(1, 999999),
            'kiosk_id' => (string) Str::uuid(),
            'preset_id' => (string) Str::uuid(),
            'preset_snapshot' => ['photo_count' => 4, 'layout' => []],
            'share_token' => Str::random(32),
            'handoff_token' => Str::random(32),
            'handoff_expires_at' => now()->addMinutes(5),
            'handoff_used_at' => null,
            'status' => 'ACTIVE',
            'amount_idr' => $this->faker->numberBetween(25000, 100000),
            'photos' => [],
            'decoration_data' => [],
        ];
    }

    /**
     * State: sesi baru dibuat, belum dimulai.
     */
    public function pending(): static
    {
        return $this->state(['status' => 'PENDING']);
    }

    /**
     * State: sesi aktif yang bisa didekorasi.
     */
    public function active(): static
    {
        return $this->state(['status' => 'ACTIVE', 'started_at' => now()]);
    }

    /**
     * State: sesi sedang mengambil foto.
     */
    public function capturing(): static
    {
        return $this->state(['status' => 'CAPTURING', 'started_at' => now()]);
    }

    /**
     * State: sesi dalam proses dekorasi.
     */
    public function decorating(): static
    {
        return $this->state(['status' => 'DECORATING', 'started_at' => now()]);
    }

    /**
     * State: sesi sudah selesai, tautan unduh masih aktif (belum expired).
     */
    public function done(): static
    {
        return $this->state([
            'status' => 'DONE',
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'share_link_expires_at' => now()->addHours(24),
        ]);
    }

    /**
     * State: sesi DONE tapi tautan unduh sudah expired (> 24 jam).
     */
    public function doneExpired(): static
    {
        return $this->state([
            'status' => 'DONE',
            'started_at' => now()->subHours(30),
            'completed_at' => now()->subHours(25),
            'share_link_expires_at' => now()->subHours(1), // sudah expired
        ]);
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
