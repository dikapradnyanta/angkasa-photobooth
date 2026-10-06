<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Setting> */
class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->word().'.'.$this->faker->word(),
            'value' => $this->faker->word(),
            'type' => 'STRING',
            'description' => $this->faker->sentence(),
            'is_public' => false,
        ];
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }

    public function asInt(int $value): static
    {
        return $this->state(['value' => $value, 'type' => 'INT']);
    }

    public function asBool(bool $value): static
    {
        return $this->state(['value' => $value, 'type' => 'BOOL']);
    }
}
