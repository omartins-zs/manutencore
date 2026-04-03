<?php

namespace Database\Factories;

use App\Enums\PlanTier;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->slug(2),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'segment' => fake()->randomElement(['Facilities', 'Climatização', 'Frota', 'Infraestrutura de TI']),
            'address' => fake()->address(),
            'plan_tier' => PlanTier::BASIC,
            'timezone' => 'America/Sao_Paulo',
            'is_active' => true,
            'settings' => [
                'alert_days_ahead' => 7,
                'warranty_alert_days' => 30,
                'critical_maintenance_gap_days' => 45,
                'require_checklist_completion' => true,
                'default_cost_hour' => 120,
                'brand_primary' => '#0EA5E9',
                'initial_technicians' => 1,
                'equipment_types' => [],
                'maintenance_policy' => [
                    'auto_generate_orders' => true,
                    'require_checklist_completion' => true,
                    'default_priority' => 'medium',
                ],
                'schedule' => [
                    'conflict_buffer_minutes' => 0,
                ],
                'sla' => [
                    'low' => ['response_hours' => 72, 'resolution_hours' => 120],
                    'medium' => ['response_hours' => 24, 'resolution_hours' => 48],
                    'high' => ['response_hours' => 8, 'resolution_hours' => 24],
                    'critical' => ['response_hours' => 2, 'resolution_hours' => 8],
                ],
            ],
        ];
    }

    public function basic(): static
    {
        return $this->state(fn () => [
            'plan_tier' => PlanTier::BASIC,
        ]);
    }

    public function professional(): static
    {
        return $this->state(fn () => [
            'plan_tier' => PlanTier::PROFESSIONAL,
        ]);
    }

    public function enterprise(): static
    {
        return $this->state(fn () => [
            'plan_tier' => PlanTier::ENTERPRISE,
        ]);
    }

    public function demo(): static
    {
        return $this->state(fn () => [
            'name' => 'Manutencore',
            'slug' => 'manutencore',
            'email' => 'contato@manutencore.test',
            'phone' => '(11) 4000-1000',
            'segment' => 'Gest\u00e3o de Manuten\u00e7\u00e3o e Facilities',
            'address' => 'Av. das Ind\u00fastrias, 1200 - S\u00e3o Paulo/SP',
            'plan_tier' => PlanTier::PROFESSIONAL,
            'timezone' => 'America/Sao_Paulo',
            'is_active' => true,
            'settings' => [
                'alert_days_ahead' => 7,
                'warranty_alert_days' => 30,
                'critical_maintenance_gap_days' => 45,
                'require_checklist_completion' => true,
                'default_cost_hour' => 140,
                'brand_primary' => '#0EA5E9',
                'initial_technicians' => 3,
                'equipment_types' => ['air_conditioning', 'fleet', 'it'],
                'maintenance_policy' => [
                    'auto_generate_orders' => true,
                    'require_checklist_completion' => true,
                    'default_priority' => 'medium',
                ],
                'schedule' => [
                    'conflict_buffer_minutes' => 15,
                ],
                'sla' => [
                    'low' => ['response_hours' => 72, 'resolution_hours' => 120],
                    'medium' => ['response_hours' => 24, 'resolution_hours' => 48],
                    'high' => ['response_hours' => 8, 'resolution_hours' => 24],
                    'critical' => ['response_hours' => 2, 'resolution_hours' => 8],
                ],
            ],
        ]);
    }

    public function initial(): static
    {
        return $this->demo();
    }
}
