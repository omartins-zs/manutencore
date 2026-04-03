<?php

namespace App\Console\Commands;

use App\Services\MaintenanceAlertService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alerts:generate-operational {--hours-ahead=24 : Janela minima em horas para alertas de manutencao proxima}')]
#[Description('Gera alertas operacionais de manutencao, garantia, criticidade e estoque minimo.')]
class GenerateOperationalAlertsCommand extends Command
{
    public function __construct(
        private readonly MaintenanceAlertService $alertService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $alerts = $this->alertService->generateOperationalAlerts((int) $this->option('hours-ahead'));

        $this->info("Alertas operacionais processados: {$alerts}");

        return self::SUCCESS;
    }
}
