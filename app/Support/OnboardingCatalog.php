<?php

namespace App\Support;

final class OnboardingCatalog
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function segments(): array
    {
        return [
            ['value' => 'Industria', 'label' => 'Indústria'],
            ['value' => 'Frota', 'label' => 'Frota e transportes'],
            ['value' => 'Climatizacao', 'label' => 'Climatização'],
            ['value' => 'Facilities', 'label' => 'Facilities e manutenção predial'],
            ['value' => 'TI', 'label' => 'Infraestrutura de TI'],
            ['value' => 'Saude', 'label' => 'Clínicas e hospitais'],
            ['value' => 'Condominio', 'label' => 'Condomínios'],
            ['value' => 'Academia', 'label' => 'Academias'],
        ];
    }

    /**
     * @return list<array{value: string, label: string, category_name: string, description: string, color: string, icon: string}>
     */
    public static function equipmentTypes(): array
    {
        return [
            [
                'value' => 'air_conditioning',
                'label' => 'Ar-condicionado',
                'category_name' => 'Ar-condicionado',
                'description' => 'Climatização, VRF, chillers e refrigeração.',
                'color' => '#0EA5E9',
                'icon' => 'fan',
            ],
            [
                'value' => 'fleet',
                'label' => 'Frota',
                'category_name' => 'Frota',
                'description' => 'Veículos, vans, caminhões e utilitários.',
                'color' => '#F59E0B',
                'icon' => 'truck',
            ],
            [
                'value' => 'it',
                'label' => 'Infra de TI',
                'category_name' => 'TI',
                'description' => 'Servidores, racks, nobreaks e infraestrutura crítica.',
                'color' => '#22C55E',
                'icon' => 'server',
            ],
            [
                'value' => 'industrial',
                'label' => 'Máquinas industriais',
                'category_name' => 'Máquina industrial',
                'description' => 'Linhas de produção, compressores e ativos fabris.',
                'color' => '#EF4444',
                'icon' => 'factory',
            ],
            [
                'value' => 'medical',
                'label' => 'Equipamento médico',
                'category_name' => 'Equipamento médico',
                'description' => 'Bombas, monitores e ativos clínicos.',
                'color' => '#8B5CF6',
                'icon' => 'heart-pulse',
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function timezones(): array
    {
        return [
            ['value' => 'America/Sao_Paulo', 'label' => 'America/Sao_Paulo'],
            ['value' => 'America/Manaus', 'label' => 'America/Manaus'],
            ['value' => 'America/Fortaleza', 'label' => 'America/Fortaleza'],
            ['value' => 'America/Belem', 'label' => 'America/Belem'],
        ];
    }
}
