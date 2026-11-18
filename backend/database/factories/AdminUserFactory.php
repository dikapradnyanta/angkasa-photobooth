<?php

namespace Database\Factories;

use App\Models\AdminUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory untuk AdminUser — digunakan di tests.
 *
 * @extends Factory<AdminUser>
 */
class AdminUserFactory extends Factory
{
    protected $model = AdminUser::class;

    public function definition(): array
    {
        return [
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'password'          => 'password', // Akan di-hash oleh cast
            'role'              => 'admin',
            'is_active'         => true,
            'email_verified_at' => now(),
        ];
    }

    /**
     * State: superadmin.
     */
    public function superAdmin(): static
    {
        return $this->state(['role' => 'superadmin']);
    }

    /**
     * State: admin yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
