<?php

namespace Database\Factories;

use App\Models\Kiosk;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Kiosk> */
class KioskFactory extends Factory
{
    protected $model = Kiosk::class;

    public function definition(): array
    {
        return [
            'name' => 'Kiosk '.$this->faker->word(),
            'location' => $this->faker->randomElement(['Lobby', 'Mall A', 'Mall B', 'Airport']),
            'status' => 'ONLINE',
            'timezone' => 'Asia/Jakarta',
            'hardware_info' => [
                'os' => 'Ubuntu 22.04',
                'app_version' => '1.0.0',
                'ip' => $this->faker->localIpv4(),
            ],
            'last_ping_at' => now(),
        ];
    }

    public function offline(): static
    {
        return $this->state(['status' => 'OFFLINE']);
    }

    public function maintenance(): static
    {
        return $this->state(['status' => 'MAINTENANCE']);
    }
}
