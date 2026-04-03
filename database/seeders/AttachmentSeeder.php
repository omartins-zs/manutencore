<?php

namespace Database\Seeders;

use App\Models\MaintenanceAttachment;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class AttachmentSeeder extends Seeder
{
    public function run(): void
    {
        $equipments = SeedCatalog::equipmentModels();
        $plans = SeedCatalog::planModels();
        $orders = SeedCatalog::orderModels();
        $users = SeedCatalog::userModels();

        foreach (SeedCatalog::attachmentDefinitions($orders, $equipments, $plans, $users) as $definition) {
            MaintenanceAttachment::updateOrCreate(
                $definition['match'],
                $definition['values'],
            );
        }
    }
}
