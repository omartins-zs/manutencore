<?php

namespace Database\Seeders;

use App\Models\ChecklistTemplate;
use App\Models\MaintenancePlan;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class MaintenancePlanSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $equipments = SeedCatalog::equipmentModels();
        $users = SeedCatalog::userModels();

        foreach (SeedCatalog::planAttributes($equipments, $users, SeedCatalog::anchor()) as $key => $attributes) {
            $plan = MaintenancePlan::updateOrCreate(
                ['company_id' => $company->id, 'equipment_id' => $equipments[$key]->id],
                $attributes,
            );

            $templateName = match ($key) {
                'air' => 'Climatização preventiva',
                'fleet' => 'Frota operacional',
                'it' => 'Infraestrutura crítica de TI',
                default => null,
            };

            if ($templateName) {
                $template = ChecklistTemplate::query()
                    ->where('company_id', $company->id)
                    ->where('name', $templateName)
                    ->first();

                if ($template) {
                    $plan->forceFill(['checklist_template_id' => $template->id])->save();
                }
            }
        }
    }
}
