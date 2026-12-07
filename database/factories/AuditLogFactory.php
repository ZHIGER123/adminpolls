<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'actor_name_snapshot' => fake()->name(),
            'action' => 'updated',
            'entity_type' => 'poll',
            'entity_id' => (string) fake()->randomNumber(),
            'old_values' => [],
            'new_values' => [],
            'ip_address' => fake()->ipv4(),
        ];
    }
}
