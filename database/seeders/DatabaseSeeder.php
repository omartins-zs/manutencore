<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CompanySeeder::class,
            UserSeeder::class,
            EquipmentCategorySeeder::class,
            EquipmentSeeder::class,
            ChecklistTemplateSeeder::class,
            MaintenancePlanSeeder::class,
            MaintenanceOrderSeeder::class,
            MaintenanceChecklistSeeder::class,
            PartSeeder::class,
            PartStockMovementSeeder::class,
            MaintenanceOrderPartSeeder::class,
            CorrectiveRequestSeeder::class,
            AlertSeeder::class,
            HistorySeeder::class,
            AttachmentSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
