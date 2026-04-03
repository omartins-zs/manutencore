<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => null,
            'auditable_type' => null,
            'auditable_id' => null,
            'action' => fake()->randomElement([
                'equipment.created',
                'maintenance_plan.updated',
                'maintenance_order.completed',
            ]),
            'old_values' => null,
            'new_values' => ['seeded' => false],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function by(User $user): static
    {
        return $this->state(fn () => [
            'company_id' => $user->company_id,
            'user_id' => $user->id,
        ]);
    }

    public function forAuditable(Model $model, ?User $user = null): static
    {
        $companyId = $model->getAttribute('company_id') ?? $user?->company_id;

        return $this->state(fn () => [
            'company_id' => $companyId,
            'user_id' => $user?->id,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
        ]);
    }
}
