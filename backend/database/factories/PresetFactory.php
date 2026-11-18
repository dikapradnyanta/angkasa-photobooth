<?php

namespace Database\Factories;

use App\Models\Preset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Preset> */
class PresetFactory extends Factory
{
    protected $model = Preset::class;

    public function definition(): array
    {
        $name = $this->faker->randomElement(['Solo Classic', '2 Orang Strip', '4 Orang Grid', 'Group Party']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.$this->faker->unique()->numberBetween(1, 999),
            'description' => $this->faker->sentence(),
            'price_idr' => $this->faker->randomElement([25000, 35000, 50000, 75000]),
            'duration_sec' => $this->faker->randomElement([60, 90, 120, 180]),
            'photo_count' => $this->faker->randomElement([2, 4, 6]),
            'layout' => ['columns' => 2, 'rows' => 2, 'orientation' => 'portrait'],
            'allowed_filters' => [],
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
