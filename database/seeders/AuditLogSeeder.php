<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $orders = SeedCatalog::orderModels();
        $equipments = SeedCatalog::equipmentModels();
        $users = SeedCatalog::userModels();

        foreach (SeedCatalog::auditLogDefinitions($orders, $equipments, $users) as $definition) {
            AuditLog::updateOrCreate(
                $definition['match'],
                $definition['values'],
            );
        }
    }
}
