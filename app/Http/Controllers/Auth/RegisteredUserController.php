<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PlanTier;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Support\CompanySettings;
use App\Support\OnboardingCatalog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'segments' => OnboardingCatalog::segments(),
            'timezones' => OnboardingCatalog::timezones(),
            'equipmentTypes' => collect(OnboardingCatalog::equipmentTypes())
                ->map(fn (array $item) => [
                    'value' => $item['value'],
                    'label' => $item['label'],
                ])
                ->values(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'company_phone' => 'nullable|string|max:30',
            'company_email' => 'nullable|string|lowercase|email|max:255',
            'company_segment' => 'nullable|string|max:255',
            'company_timezone' => 'nullable|timezone',
            'company_address' => 'nullable|string|max:1000',
            'initial_technicians' => 'nullable|integer|min:0|max:100',
            'equipment_types' => 'nullable|array',
            'equipment_types.*' => 'string|max:50',
            'maintenance_policy.auto_generate_orders' => 'nullable|boolean',
            'maintenance_policy.require_checklist_completion' => 'nullable|boolean',
            'maintenance_policy.default_priority' => 'nullable|in:low,medium,high,critical',
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request): User {
            $companyEmail = $request->input('company_email') ?: $request->input('email');
            $companyTimezone = $request->input('company_timezone') ?: 'America/Sao_Paulo';
            $equipmentTypes = collect($request->input('equipment_types', []))
                ->filter(fn ($value) => is_string($value) && $value !== '')
                ->values()
                ->all();
            $settings = CompanySettings::for(null);
            $settings['initial_technicians'] = (int) $request->integer('initial_technicians', 1);
            $settings['equipment_types'] = $equipmentTypes;
            $settings['maintenance_policy'] = array_replace(
                data_get($settings, 'maintenance_policy', []),
                $request->input('maintenance_policy', []),
            );

            $company = Company::create([
                'name' => $request->input('company_name'),
                'email' => $companyEmail,
                'phone' => $request->input('company_phone') ?: null,
                'segment' => $request->input('company_segment'),
                'address' => $request->input('company_address'),
                'plan_tier' => PlanTier::BASIC,
                'timezone' => $companyTimezone,
                'settings' => $settings,
            ]);

            $catalog = collect(OnboardingCatalog::equipmentTypes())
                ->keyBy('value');

            foreach ($equipmentTypes as $equipmentType) {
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

            return User::create([
                'company_id' => $company->id,
                'name' => $request->name,
                'email' => $request->email,
                'status' => UserStatus::ACTIVE,
                'role' => UserRole::OWNER,
                'password' => Hash::make($request->password),
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
