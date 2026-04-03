<?php

namespace Database\Seeders;

use App\Enums\MaintenanceType;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class ChecklistTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();

        $templates = [
            'Climatização preventiva' => [
                'description' => 'Rotina padrão para sistemas de climatização e VRF.',
                'maintenance_type' => MaintenanceType::PREVENTIVE,
                'items' => [
                    ['title' => 'Limpar filtros', 'input_type' => 'checkbox'],
                    ['title' => 'Conferir pressão do sistema', 'input_type' => 'number'],
                    ['title' => 'Registrar temperatura de saída', 'input_type' => 'number'],
                ],
            ],
            'Frota operacional' => [
                'description' => 'Checklist de inspeção e revisão para veículos de campo.',
                'maintenance_type' => MaintenanceType::INSPECTION,
                'items' => [
                    ['title' => 'Validar troca de óleo', 'input_type' => 'checkbox'],
                    ['title' => 'Checar pneus e calibragem', 'input_type' => 'yes_no'],
                    ['title' => 'Anexar foto do hodômetro', 'input_type' => 'photo_required'],
                ],
            ],
            'Infraestrutura crítica de TI' => [
                'description' => 'Checklist voltado a servidores e ativos críticos.',
                'maintenance_type' => MaintenanceType::REVIEW,
                'items' => [
                    ['title' => 'Validar status SMART dos discos', 'input_type' => 'yes_no'],
                    ['title' => 'Executar teste de redundância', 'input_type' => 'checkbox'],
                    ['title' => 'Registrar evidência da execução', 'input_type' => 'photo_required'],
                ],
            ],
        ];

        foreach ($templates as $name => $data) {
            $template = ChecklistTemplate::updateOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                [
                    'description' => $data['description'],
                    'maintenance_type' => $data['maintenance_type'],
                    'is_active' => true,
                ],
            );

            $keptIds = [];

            foreach ($data['items'] as $index => $item) {
                $record = ChecklistTemplateItem::updateOrCreate(
                    [
                        'checklist_template_id' => $template->id,
                        'title' => $item['title'],
                    ],
                    [
                        'description' => null,
                        'sort_order' => $index + 1,
                        'is_required' => true,
                        'input_type' => $item['input_type'],
                    ],
                );

                $keptIds[] = $record->id;
            }

            ChecklistTemplateItem::query()
                ->where('checklist_template_id', $template->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        }
    }
}
