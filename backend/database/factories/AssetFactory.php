<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(Asset::TYPES);

        return [
            'name' => ucfirst($this->faker->word()).' '.$type,
            'admin_user_id' => $this->faker->uuid(),
            'type' => $type,
            'cloudinary_id' => 'angkasabooth/'.strtolower($type).'/'.$this->faker->unique()->uuid(),
            'url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/w_200/sample.jpg',
            'tags' => $this->faker->randomElements(['holiday', 'birthday', 'kawaii', 'vintage', 'minimal'], 2),
            'meta' => ['width' => 800, 'height' => 800, 'format' => 'png', 'size_bytes' => 102400],
            'layout' => 'single',
            'is_active' => true,
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    public function ofType(string $type): static
    {
        return $this->state(['type' => strtoupper($type)]);
    }
}
