<?php

namespace App\Console\Commands;

use App\Services\MaintenanceAlertService;
use App\Services\MaintenanceOrderGenerationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('maintenance:generate-orders {--company= : ID da empresa} {--with-alerts : Gera e envia alertas apos a criacao}')]
#[Description('Gera ordens de manutencao automaticamente com base na periodicidade.')]
class GenerateMaintenanceOrdersCommand extends Command
{
    public function __construct(
        private readonly MaintenanceOrderGenerationService $generationService,
        private readonly MaintenanceAlertService $alertService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $companyId = $this->option('company');
        $generated = $this->generationService->generateDueOrders(
            $companyId ? (int) $companyId : null,
        );

        $this->info("Ordens geradas: {$generated}");

        if ($this->option('with-alerts')) {
            $alerts = $this->alertService->generateOperationalAlerts();
            $this->info("Alertas processados: {$alerts}");
        }

        return self::SUCCESS;
    }
}
