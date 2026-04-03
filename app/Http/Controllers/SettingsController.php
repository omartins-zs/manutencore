<?php

namespace App\Http\Controllers;

use App\Enums\MaintenancePriority;
use App\Http\Requests\UpdateCompanySettingsRequest;
use App\Models\Company;
use App\Models\EquipmentCategory;
use App\Support\CompanySettings;
use App\Support\OnboardingCatalog;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Company $company): Response
    {
        $this->authorize('update', $company);

        return Inertia::render('Settings/Edit', [
            'company' => tap($company)->setAttribute('settings', CompanySettings::for($company)),
            'segments' => OnboardingCatalog::segments(),
            'timezones' => OnboardingCatalog::timezones(),
            'equipmentTypes' => collect(OnboardingCatalog::equipmentTypes())
                ->map(fn (array $item) => [
                    'value' => $item['value'],
                    'label' => $item['label'],
                ])
                ->values(),
            'priorities' => collect(MaintenancePriority::cases())
                ->map(fn (MaintenancePriority $priority) => [
                    'value' => $priority->value,
                    'label' => $priority->label(),
                ])
                ->values(),
        ]);
    }

    public function update(UpdateCompanySettingsRequest $request, Company $company): RedirectResponse
    {
        $data = $request->validated();
        $settings = $this->mergeSettings(
            CompanySettings::for($company),
            $data['settings'] ?? [],
        );

        $company->update([
            ...collect($data)->except('settings')->all(),
            'settings' => $settings,
        ]);

        $catalog = collect(OnboardingCatalog::equipmentTypes())
            ->keyBy('value');

        foreach (($settings['equipment_types'] ?? []) as $equipmentType) {
            $definition = $catalog->get($equipmentType);

            if (! is_array($definition)) {
                continue;
            }

            EquipmentCategory::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'name' => $definition['category_name'],
                ],
                [
                    'description' => $definition['description'],
                    'color' => $definition['color'],
                    'icon' => $definition['icon'],
                ],
            );
        }

        return to_route('settings.edit', $company)->with('success', 'Configuracoes atualizadas com sucesso.');
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $updates
     * @return array<string, mixed>
     */
    private function mergeSettings(array $base, array $updates): array
    {
        foreach ($updates as $key => $value) {
            if (! is_array($value) || array_is_list($value)) {
                $base[$key] = $value;

                continue;
            }

            if (! isset($base[$key]) || ! is_array($base[$key])) {
                $base[$key] = $value;

                continue;
            }

            $base[$key] = $this->mergeSettings($base[$key], $value);
        }

        return $base;
    }
}
