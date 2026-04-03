<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceOrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Requests\StoreUserManagementRequest;
use App\Http\Requests\UpdateUserManagementRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->only(['search', 'role', 'status']);
        $companyId = $request->user()?->company_id;

        $usersQuery = User::query()
            ->forCompany($companyId)
            ->withCount([
                'assignedOrders',
                'assignedOrders as completed_orders_count' => fn ($query) => $query->where('status', MaintenanceOrderStatus::COMPLETED),
                'correctiveRequests',
            ])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name');

        $users = (clone $usersQuery)
            ->paginate(12)
            ->withQueryString();

        $summaryBase = User::query()->forCompany($companyId);

        return Inertia::render('Users/Index', [
            'filters' => $filters,
            'users' => $users,
            'summary' => [
                'total' => (clone $summaryBase)->count(),
                'active' => (clone $summaryBase)->where('status', UserStatus::ACTIVE)->count(),
                'inactive' => (clone $summaryBase)->where('status', UserStatus::INACTIVE)->count(),
                'managers' => (clone $summaryBase)->whereIn('role', [UserRole::OWNER, UserRole::ADMIN])->count(),
                'technicians' => (clone $summaryBase)->where('role', UserRole::TECHNICIAN)->count(),
            ],
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->values(),
            'statuses' => [
                ['value' => UserStatus::ACTIVE->value, 'label' => 'Ativo'],
                ['value' => UserStatus::INACTIVE->value, 'label' => 'Inativo'],
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('Users/Form', [
            'userRecord' => null,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->values(),
            'statuses' => [
                ['value' => UserStatus::ACTIVE->value, 'label' => 'Ativo'],
                ['value' => UserStatus::INACTIVE->value, 'label' => 'Inativo'],
            ],
        ]);
    }

    public function store(StoreUserManagementRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        return to_route('users.show', $user)->with('success', 'Usuário criado com sucesso.');
    }

    public function show(User $user): Response
    {
        $this->authorize('view', $user);

        $user->loadCount([
            'assignedOrders',
            'assignedOrders as completed_orders_count' => fn ($query) => $query->where('status', MaintenanceOrderStatus::COMPLETED),
            'assignedOrders as overdue_orders_count' => fn ($query) => $query->where('status', MaintenanceOrderStatus::OVERDUE),
            'correctiveRequests',
            'openedOrders',
        ]);

        $recentAssignedOrders = $user->assignedOrders()
            ->with(['equipment:id,name,code'])
            ->latest('scheduled_at')
            ->limit(6)
            ->get([
                'id',
                'equipment_id',
                'order_number',
                'title',
                'status',
                'priority',
                'scheduled_at',
                'completed_at',
                'total_cost',
            ]);

        $recentOpenedOrders = $user->openedOrders()
            ->with(['equipment:id,name,code'])
            ->latest()
            ->limit(6)
            ->get([
                'id',
                'equipment_id',
                'order_number',
                'title',
                'status',
                'priority',
                'scheduled_at',
                'completed_at',
                'total_cost',
            ]);

        return Inertia::render('Users/Show', [
            'userRecord' => $user,
            'stats' => [
                'assigned_orders' => (int) data_get($user, 'assigned_orders_count', 0),
                'completed_orders' => (int) data_get($user, 'completed_orders_count', 0),
                'overdue_orders' => (int) data_get($user, 'overdue_orders_count', 0),
                'opened_orders' => (int) data_get($user, 'opened_orders_count', 0),
                'corrective_requests' => (int) data_get($user, 'corrective_requests_count', 0),
            ],
            'recentAssignedOrders' => $recentAssignedOrders,
            'recentOpenedOrders' => $recentOpenedOrders,
        ]);
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        return Inertia::render('Users/Form', [
            'userRecord' => $user,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->values(),
            'statuses' => [
                ['value' => UserStatus::ACTIVE->value, 'label' => 'Ativo'],
                ['value' => UserStatus::INACTIVE->value, 'label' => 'Inativo'],
            ],
        ]);
    }

    public function update(UpdateUserManagementRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return to_route('users.show', $user)->with('success', 'Usuário atualizado com sucesso.');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $user->forceFill(['status' => UserStatus::ACTIVE])->save();

        return back()->with('success', 'Usuário reativado com sucesso.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ($request->user()?->is($user)) {
            return back()->with('error', 'Você não pode inativar sua própria conta por aqui.');
        }

        $user->forceFill(['status' => UserStatus::INACTIVE])->save();

        return back()->with('success', 'Usuário inativado com sucesso.');
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        Password::sendResetLink(['email' => $user->email]);

        return back()->with('success', 'Link de redefinição enviado para o usuário.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        return $this->deactivate($request, $user);
    }
}
