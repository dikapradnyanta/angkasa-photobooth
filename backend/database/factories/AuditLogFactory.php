<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'admin_user_id' => (string) Str::uuid(),
            'admin_email' => $this->faker->safeEmail(),
            'action' => $this->faker->randomElement([
                'session.cancel', 'session.refund',
                'preset.create', 'preset.update', 'preset.delete',
                'kiosk.restart', 'kiosk.maintenance',
                'admin.create', 'setting.update',
            ]),
            'resource_type' => $this->faker->randomElement(['Session', 'Preset', 'Kiosk', 'Setting']),
            'resource_id' => (string) Str::uuid(),
            'changes' => ['before' => [], 'after' => []],
            'meta' => ['ip' => $this->faker->ipv4(), 'user_agent' => $this->faker->userAgent()],
        ];
    }
}
