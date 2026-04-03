<?php

namespace Database\Seeders\Support;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\Part;
use App\Models\User;
use Carbon\CarbonImmutable;

final class SeedCatalog
{
    public const COMPANY_EMAIL = 'contato@manutencore.test';

    /**
     * @return array<string, string>
     */
    public static function userEmails(): array
    {
        return [
            'owner' => 'owner@manutencore.test',
            'admin' => 'admin@manutencore.test',
            'technician' => 'tecnico@manutencore.test',
            'viewer' => 'viewer@manutencore.test',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoryNames(): array
    {
        return [
            'air' => 'Ar-condicionado',
            'fleet' => 'Frota',
            'it' => 'TI',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function equipmentCodes(): array
    {
        return [
            'air' => 'AC-001',
            'fleet' => 'VAN-014',
            'it' => 'SRV-ERP-01',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function planNames(): array
    {
        return [
            'air' => 'Plano mensal de climatização',
            'fleet' => 'Plano trimestral da frota',
            'it' => 'Plano semestral do servidor ERP',
        ];
    }

    public static function anchor(): CarbonImmutable
    {
        return CarbonImmutable::today('America/Sao_Paulo')->setTime(9, 0);
    }

    /**
     * @return array<string, mixed>
     */
    public static function companyAttributes(): array
    {
        return Company::factory()->initial()->raw();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function userAttributes(Company $company): array
    {
        $emails = self::userEmails();

        return [
            'owner' => User::factory()->forCompany($company)->owner()->raw([
                'name' => 'Marina Rocha',
                'email' => $emails['owner'],
                'phone' => '(11) 99999-1000',
            ]),
            'admin' => User::factory()->forCompany($company)->admin()->raw([
                'name' => 'Rafael Lima',
                'email' => $emails['admin'],
                'phone' => '(11) 99999-1001',
            ]),
            'technician' => User::factory()->forCompany($company)->technician()->raw([
                'name' => 'João Batista',
                'email' => $emails['technician'],
                'phone' => '(11) 99999-1002',
            ]),
            'viewer' => User::factory()->forCompany($company)->viewer()->raw([
                'name' => 'Paula Nunes',
                'email' => $emails['viewer'],
                'phone' => '(11) 99999-1003',
            ]),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function categoryAttributes(Company $company): array
    {
        return [
            'air' => EquipmentCategory::factory()->forCompany($company)->raw([
                'name' => self::categoryNames()['air'],
                'description' => 'Equipamentos de climatização e refrigeração.',
            ]),
            'fleet' => EquipmentCategory::factory()->forCompany($company)->raw([
                'name' => self::categoryNames()['fleet'],
                'description' => 'Veículos utilizados nas operações de campo.',
            ]),
            'it' => EquipmentCategory::factory()->forCompany($company)->raw([
                'name' => self::categoryNames()['it'],
                'description' => 'Servidores, storages e ativos críticos de tecnologia.',
            ]),
        ];
    }

    /**
     * @param  array<string, EquipmentCategory>  $categories
     * @param  array<string, User>  $users
     * @return array<string, array<string, mixed>>
     */
    public static function equipmentAttributes(
        Company $company,
        array $categories,
        array $users,
        CarbonImmutable $anchor,
    ): array {
        return [
            'air' => Equipment::factory()
                ->forCompany($company)
                ->forCategory($categories['air'])
                ->responsible($users['technician'])
                ->active()
                ->raw([
                    'name' => 'Central VRF Recepção',
                    'code' => self::equipmentCodes()['air'],
                    'location' => 'Bloco A - Recepção',
                    'acquisition_date' => $anchor->subYears(2)->toDateString(),
                    'notes' => 'Equipamento crítico para conforto térmico do lobby.',
                    'total_usage_hours' => 4210,
                    'last_maintenance_at' => $anchor->subDays(35),
                ]),
            'fleet' => Equipment::factory()
                ->forCompany($company)
                ->forCategory($categories['fleet'])
                ->responsible($users['admin'])
                ->active()
                ->raw([
                    'name' => 'Van de Atendimento 014',
                    'code' => self::equipmentCodes()['fleet'],
                    'location' => 'Pátio logístico',
                    'acquisition_date' => $anchor->subYear()->toDateString(),
                    'notes' => 'Veículo usado para atendimento externo e visitas técnicas.',
                    'total_usage_hours' => 1820,
                    'last_maintenance_at' => $anchor->subDays(12),
                ]),
            'it' => Equipment::factory()
                ->forCompany($company)
                ->forCategory($categories['it'])
                ->responsible($users['owner'])
                ->stopped()
                ->raw([
                    'name' => 'Servidor ERP Principal',
                    'code' => self::equipmentCodes()['it'],
                    'location' => 'CPD - Rack 02',
                    'acquisition_date' => $anchor->subYears(3)->toDateString(),
                    'notes' => 'Servidor do ERP aguardando troca preventiva de SSD.',
                    'total_usage_hours' => 9380,
                    'last_maintenance_at' => $anchor->subDays(92),
                ]),
        ];
    }

    /**
     * @param  array<string, Equipment>  $equipments
     * @param  array<string, User>  $users
     * @return array<string, array<string, mixed>>
     */
    public static function planAttributes(
        array $equipments,
        array $users,
        CarbonImmutable $anchor,
    ): array {
        return [
            'air' => MaintenancePlan::factory()
                ->forEquipment($equipments['air'])
                ->responsible($users['technician'])
                ->monthly()
                ->raw([
                    'name' => self::planNames()['air'],
                    'checklist_template' => self::defaultChecklist([
                        'Limpar filtros',
                        'Conferir pressão do sistema',
                        'Registrar temperatura de saída',
                    ]),
                    'starts_at' => $anchor->subMonths(6),
                    'next_due_at' => $anchor->subDays(2),
                ]),
            'fleet' => MaintenancePlan::factory()
                ->forEquipment($equipments['fleet'])
                ->responsible($users['admin'])
                ->quarterly()
                ->raw([
                    'name' => self::planNames()['fleet'],
                    'checklist_template' => self::defaultChecklist([
                        'Validar troca de óleo',
                        'Conferir freios',
                        'Checar pneus e calibragem',
                    ]),
                    'starts_at' => $anchor->subMonths(9),
                    'next_due_at' => $anchor->addDays(3),
                ]),
            'it' => MaintenancePlan::factory()
                ->forEquipment($equipments['it'])
                ->responsible($users['owner'])
                ->semiannual()
                ->raw([
                    'name' => self::planNames()['it'],
                    'checklist_template' => self::defaultChecklist([
                        'Validar status SMART dos discos',
                        'Aplicar limpeza interna',
                        ['item' => 'Executar teste de redundância', 'input_type' => 'photo_required'],
                    ]),
                    'starts_at' => $anchor->subYear(),
                    'next_due_at' => $anchor->subDays(7),
                ]),
        ];
    }

    /**
     * @param  array<string, MaintenancePlan>  $plans
     * @param  array<string, User>  $users
     * @return array<string, array{match: array<string, mixed>, values: array<string, mixed>}>
     */
    public static function orderDefinitions(
        Company $company,
        array $plans,
        array $users,
        CarbonImmutable $anchor,
    ): array {
        return [
            'overdue' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_plan_id' => $plans['air']->id,
                    'status' => 'overdue',
                ],
                'values' => MaintenanceOrder::factory()
                    ->forPlan($plans['air'])
                    ->assignedTo($users['technician'])
                    ->overdue()
                    ->raw([
                        'scheduled_at' => $anchor->subDays(2),
                        'observations' => 'Manutenção não realizada na data prevista por alta demanda.',
                    ]),
            ],
            'pending' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_plan_id' => $plans['fleet']->id,
                    'status' => 'pending',
                ],
                'values' => MaintenanceOrder::factory()
                    ->forPlan($plans['fleet'])
                    ->assignedTo($users['admin'])
                    ->pending()
                    ->raw([
                        'scheduled_at' => $anchor->addDays(3),
                        'observations' => 'Revisão preventiva agendada para a próxima janela operacional.',
                    ]),
            ],
            'in_progress' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_plan_id' => $plans['it']->id,
                    'status' => 'in_progress',
                ],
                'values' => MaintenanceOrder::factory()
                    ->forPlan($plans['it'])
                    ->assignedTo($users['owner'])
                    ->inProgress()
                    ->raw([
                        'scheduled_at' => $anchor->subHours(6),
                        'started_at' => $anchor->subHours(4),
                        'observations' => 'Equipe iniciou análise de degradação dos discos.',
                    ]),
            ],
            'completed' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_plan_id' => $plans['fleet']->id,
                    'status' => 'completed',
                ],
                'values' => MaintenanceOrder::factory()
                    ->forPlan($plans['fleet'])
                    ->assignedTo($users['technician'])
                    ->completed($users['admin'])
                    ->raw([
                        'scheduled_at' => $anchor->subDays(8),
                        'started_at' => $anchor->subDays(8)->addHours(2),
                        'completed_at' => $anchor->subDays(8)->addHours(5),
                        'observations' => 'Checklist concluído e veículo liberado para operação.',
                    ]),
            ],
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function checklistDefinitions(): array
    {
        return [
            'overdue' => [
                ['item' => 'Limpar filtros', 'is_required' => true, 'is_checked' => true],
                ['item' => 'Conferir pressão do sistema', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Registrar temperatura de saída', 'is_required' => true, 'is_checked' => false],
            ],
            'pending' => [
                ['item' => 'Validar troca de óleo', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Conferir freios', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Checar pneus e calibragem', 'is_required' => true, 'is_checked' => false],
            ],
            'in_progress' => [
                ['item' => 'Validar status SMART dos discos', 'is_required' => true, 'is_checked' => true],
                ['item' => 'Aplicar limpeza interna', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Executar teste de redundância', 'input_type' => 'photo_required', 'is_required' => true, 'is_checked' => false],
            ],
            'completed' => [
                ['item' => 'Validar troca de óleo', 'is_required' => true, 'is_checked' => true],
                ['item' => 'Conferir freios', 'is_required' => true, 'is_checked' => true],
                ['item' => 'Checar pneus e calibragem', 'is_required' => true, 'is_checked' => true],
            ],
        ];
    }

    /**
     * @param  array<string, MaintenanceOrder>  $orders
     * @param  array<string, Part>  $parts
     * @return array<string, array{match: array<string, mixed>, values: array<string, mixed>}>
     */
    public static function alertDefinitions(
        Company $company,
        array $orders,
        array $parts,
        CarbonImmutable $anchor,
    ): array {
        return [
            'overdue' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['overdue']->id,
                    'type' => 'overdue_maintenance',
                ],
                'values' => Alert::factory()
                    ->forOrder($orders['overdue'])
                    ->overdue()
                    ->raw([
                        'title' => 'Manutenção atrasada no VRF da recepção',
                        'message' => 'A ordem preventiva do equipamento AC-001 está atrasada e exige ação imediata.',
                        'metadata' => ['seeded' => true, 'company' => $company->name],
                        'sent_at' => $anchor,
                    ]),
            ],
            'upcoming' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['pending']->id,
                    'type' => 'upcoming_maintenance',
                ],
                'values' => Alert::factory()
                    ->forOrder($orders['pending'])
                    ->upcoming()
                    ->raw([
                        'title' => 'Revisão da frota vence em 3 dias',
                        'message' => 'A ordem preventiva da VAN-014 está próxima do vencimento.',
                        'metadata' => ['seeded' => true, 'company' => $company->name],
                        'sent_at' => $anchor,
                    ]),
            ],
            'stopped' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['in_progress']->id,
                    'type' => 'equipment_stopped',
                ],
                'values' => Alert::factory()
                    ->forOrder($orders['in_progress'])
                    ->equipmentStopped()
                    ->read()
                    ->raw([
                        'title' => 'Servidor ERP está em manutenção',
                        'message' => 'O servidor principal segue em manutenção planejada com equipe atuando.',
                        'metadata' => ['seeded' => true, 'company' => $company->name],
                        'sent_at' => $anchor,
                    ]),
            ],
            'low_stock' => [
                'match' => [
                    'company_id' => $company->id,
                    'type' => 'low_stock',
                    'title' => "Estoque mínimo: {$parts['ssd']->name}",
                ],
                'values' => Alert::factory()
                    ->raw([
                        'company_id' => $company->id,
                        'maintenance_order_id' => null,
                        'equipment_id' => null,
                        'type' => 'low_stock',
                        'level' => 'warning',
                        'title' => "Estoque mínimo: {$parts['ssd']->name}",
                        'message' => "A peça {$parts['ssd']->name} está no limite mínimo de estoque.",
                        'metadata' => [
                            'seeded' => true,
                            'part_id' => $parts['ssd']->id,
                            'sku' => $parts['ssd']->sku,
                        ],
                        'sent_at' => $anchor,
                    ]),
            ],
        ];
    }

    /**
     * @param  array<string, MaintenanceOrder>  $orders
     * @param  array<string, User>  $users
     * @return array<string, array{match: array<string, mixed>, values: array<string, mixed>}>
     */
    public static function historyDefinitions(Company $company, array $orders, array $users): array
    {
        return [
            'created' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['overdue']->id,
                    'action' => 'maintenance_order.created',
                ],
                'values' => MaintenanceHistory::factory()
                    ->forOrder($orders['overdue'], $users['technician'])
                    ->raw([
                        'action' => 'maintenance_order.created',
                        'description' => 'Ordem preventiva do equipamento AC-001 criada automaticamente.',
                        'metadata' => ['seeded' => true],
                    ]),
            ],
            'status_changed' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['in_progress']->id,
                    'action' => 'maintenance_order.status_changed',
                ],
                'values' => MaintenanceHistory::factory()
                    ->forOrder($orders['in_progress'], $users['owner'])
                    ->raw([
                        'action' => 'maintenance_order.status_changed',
                        'description' => 'Ordem do servidor ERP movida para Em andamento.',
                        'metadata' => ['seeded' => true],
                    ]),
            ],
            'completed' => [
                'match' => [
                    'company_id' => $company->id,
                    'maintenance_order_id' => $orders['completed']->id,
                    'action' => 'maintenance_order.completed',
                ],
                'values' => MaintenanceHistory::factory()
                    ->forOrder($orders['completed'], $users['admin'])
                    ->completed()
                    ->raw([
                        'action' => 'maintenance_order.completed',
                        'description' => 'Ordem concluída e frota liberada para operação.',
                        'metadata' => ['seeded' => true],
                    ]),
            ],
        ];
    }

    /**
     * @param  array<string, MaintenanceOrder>  $orders
     * @param  array<string, Equipment>  $equipments
     * @param  array<string, MaintenancePlan>  $plans
     * @param  array<string, User>  $users
     * @return array<string, array{match: array<string, mixed>, values: array<string, mixed>}>
     */
    public static function attachmentDefinitions(array $orders, array $equipments, array $plans, array $users): array
    {
        return [
            'overdue' => [
                'match' => [
                    'company_id' => $orders['overdue']->company_id,
                    'file_path' => 'initial/overdue-ac-001.jpg',
                ],
                'values' => MaintenanceAttachment::factory()
                    ->forOrder($orders['overdue'], $users['technician'])
                    ->image()
                    ->raw([
                        'file_name' => 'overdue-ac-001.jpg',
                        'file_path' => 'initial/overdue-ac-001.jpg',
                    ]),
            ],
            'completed' => [
                'match' => [
                    'company_id' => $orders['completed']->company_id,
                    'file_path' => 'initial/van-014-checklist.pdf',
                ],
                'values' => MaintenanceAttachment::factory()
                    ->forOrder($orders['completed'], $users['admin'])
                    ->document()
                    ->raw([
                        'file_name' => 'van-014-checklist.pdf',
                        'file_path' => 'initial/van-014-checklist.pdf',
                    ]),
            ],
            'equipment_manual' => [
                'match' => [
                    'company_id' => $equipments['air']->company_id,
                    'file_path' => 'initial/vrf-manual.pdf',
                ],
                'values' => MaintenanceAttachment::factory()
                    ->forEquipment($equipments['air'], $users['admin'])
                    ->document()
                    ->raw([
                        'file_name' => 'vrf-manual.pdf',
                        'original_name' => 'vrf-manual.pdf',
                        'file_path' => 'initial/vrf-manual.pdf',
                    ]),
            ],
            'plan_procedure' => [
                'match' => [
                    'company_id' => $plans['it']->company_id,
                    'file_path' => 'initial/servidor-erp-procedimento.pdf',
                ],
                'values' => MaintenanceAttachment::factory()
                    ->forPlan($plans['it'], $users['owner'])
                    ->document()
                    ->raw([
                        'file_name' => 'servidor-erp-procedimento.pdf',
                        'original_name' => 'servidor-erp-procedimento.pdf',
                        'file_path' => 'initial/servidor-erp-procedimento.pdf',
                    ]),
            ],
        ];
    }

    /**
     * @param  array<string, MaintenanceOrder>  $orders
     * @param  array<string, Equipment>  $equipments
     * @param  array<string, User>  $users
     * @return array<string, array{match: array<string, mixed>, values: array<string, mixed>}>
     */
    public static function auditLogDefinitions(array $orders, array $equipments, array $users): array
    {
        return [
            'equipment_updated' => [
                'match' => [
                    'company_id' => $equipments['air']->company_id,
                    'action' => 'equipment.updated',
                    'auditable_type' => Equipment::class,
                    'auditable_id' => $equipments['air']->id,
                ],
                'values' => AuditLog::factory()
                    ->forAuditable($equipments['air'], $users['admin'])
                    ->raw([
                        'action' => 'equipment.updated',
                        'new_values' => ['status' => $equipments['air']->status->value],
                    ]),
            ],
            'order_completed' => [
                'match' => [
                    'company_id' => $orders['completed']->company_id,
                    'action' => 'maintenance_order.completed',
                    'auditable_type' => MaintenanceOrder::class,
                    'auditable_id' => $orders['completed']->id,
                ],
                'values' => AuditLog::factory()
                    ->forAuditable($orders['completed'], $users['admin'])
                    ->raw([
                        'action' => 'maintenance_order.completed',
                        'new_values' => ['status' => $orders['completed']->status->value],
                    ]),
            ],
        ];
    }

    public static function companyModel(): Company
    {
        return Company::query()->where('email', self::COMPANY_EMAIL)->firstOrFail();
    }

    /**
     * @return array<string, User>
     */
    public static function userModels(): array
    {
        $emails = self::userEmails();

        return [
            'owner' => User::query()->where('email', $emails['owner'])->firstOrFail(),
            'admin' => User::query()->where('email', $emails['admin'])->firstOrFail(),
            'technician' => User::query()->where('email', $emails['technician'])->firstOrFail(),
            'viewer' => User::query()->where('email', $emails['viewer'])->firstOrFail(),
        ];
    }

    /**
     * @return array<string, EquipmentCategory>
     */
    public static function categoryModels(): array
    {
        $names = self::categoryNames();

        return [
            'air' => EquipmentCategory::query()->where('name', $names['air'])->firstOrFail(),
            'fleet' => EquipmentCategory::query()->where('name', $names['fleet'])->firstOrFail(),
            'it' => EquipmentCategory::query()->where('name', $names['it'])->firstOrFail(),
        ];
    }

    /**
     * @return array<string, Equipment>
     */
    public static function equipmentModels(): array
    {
        $codes = self::equipmentCodes();

        return [
            'air' => Equipment::query()->where('code', $codes['air'])->firstOrFail(),
            'fleet' => Equipment::query()->where('code', $codes['fleet'])->firstOrFail(),
            'it' => Equipment::query()->where('code', $codes['it'])->firstOrFail(),
        ];
    }

    /**
     * @return array<string, MaintenancePlan>
     */
    public static function planModels(): array
    {
        $equipments = self::equipmentModels();

        return [
            'air' => MaintenancePlan::query()->where('equipment_id', $equipments['air']->id)->firstOrFail(),
            'fleet' => MaintenancePlan::query()->where('equipment_id', $equipments['fleet']->id)->firstOrFail(),
            'it' => MaintenancePlan::query()->where('equipment_id', $equipments['it']->id)->firstOrFail(),
        ];
    }

    /**
     * @return array<string, Part>
     */
    public static function partModels(): array
    {
        return [
            'filter' => Part::query()->where('sku', 'FLT-AR-01')->firstOrFail(),
            'oil' => Part::query()->where('sku', 'OLEO-5W30')->firstOrFail(),
            'ssd' => Part::query()->where('sku', 'SSD-1TB')->firstOrFail(),
        ];
    }

    /**
     * @return array<string, MaintenanceOrder>
     */
    public static function orderModels(): array
    {
        $plans = self::planModels();

        return [
            'overdue' => MaintenanceOrder::query()
                ->where('maintenance_plan_id', $plans['air']->id)
                ->where('status', 'overdue')
                ->firstOrFail(),
            'pending' => MaintenanceOrder::query()
                ->where('maintenance_plan_id', $plans['fleet']->id)
                ->where('status', 'pending')
                ->firstOrFail(),
            'in_progress' => MaintenanceOrder::query()
                ->where('maintenance_plan_id', $plans['it']->id)
                ->where('status', 'in_progress')
                ->firstOrFail(),
            'completed' => MaintenanceOrder::query()
                ->where('maintenance_plan_id', $plans['fleet']->id)
                ->where('status', 'completed')
                ->firstOrFail(),
        ];
    }

    /**
     * @param  list<string|array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function defaultChecklist(array $items): array
    {
        return collect($items)
            ->values()
            ->map(function (string|array $item, int $index): array {
                if (is_array($item)) {
                    return [
                        'item' => (string) ($item['item'] ?? ''),
                        'is_required' => (bool) ($item['is_required'] ?? true),
                        'input_type' => (string) ($item['input_type'] ?? 'checkbox'),
                        'position' => $index + 1,
                    ];
                }

                return [
                    'item' => $item,
                    'is_required' => true,
                    'input_type' => 'checkbox',
                    'position' => $index + 1,
                ];
            })
            ->all();
    }
}
