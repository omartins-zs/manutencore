<?php

namespace Database\Seeders;

use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Models\CorrectiveRequest;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class CorrectiveRequestSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $equipments = SeedCatalog::equipmentModels();
        $users = SeedCatalog::userModels();
        $orders = SeedCatalog::orderModels();

        CorrectiveRequest::updateOrCreate(
            [
                'company_id' => $company->id,
                'issue_description' => 'Ruído anormal e queda de rendimento no VRF da recepção.',
            ],
            [
                'equipment_id' => $equipments['air']->id,
                'created_by_user_id' => $users['admin']->id,
                'requester_name' => 'Recepção principal',
                'requester_phone' => '(11) 4000-2000',
                'impact_level' => ImpactLevel::HIGH,
                'status' => CorrectiveRequestStatus::NEW,
                'occurrence_at' => now()->subHours(5),
            ],
        );

        CorrectiveRequest::updateOrCreate(
            [
                'company_id' => $company->id,
                'issue_description' => 'Alerta de degradação de disco no servidor ERP.',
            ],
            [
                'equipment_id' => $equipments['it']->id,
                'maintenance_order_id' => $orders['in_progress']->id,
                'created_by_user_id' => $users['owner']->id,
                'requester_name' => 'Time de TI',
                'requester_phone' => '(11) 4000-3000',
                'impact_level' => ImpactLevel::CRITICAL,
                'status' => CorrectiveRequestStatus::CONVERTED,
                'occurrence_at' => now()->subDay(),
            ],
        );
    }
}
