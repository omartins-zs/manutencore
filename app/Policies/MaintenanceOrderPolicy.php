<?php

namespace App\Policies;

use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class MaintenanceOrderPolicy
{
    use ChecksCompanyAccess;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return $this->sameCompany($user, $maintenanceOrder);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        if (! $this->sameCompany($user, $maintenanceOrder)) {
            return false;
        }

        if ($this->canManage($user)) {
            return true;
        }

        return $user->isTechnician()
            && $maintenanceOrder->assigned_user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return $this->sameCompany($user, $maintenanceOrder) && $this->canManage($user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return $this->sameCompany($user, $maintenanceOrder) && $this->canManage($user);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return false;
    }

    public function complete(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return $this->update($user, $maintenanceOrder);
    }

    public function reopen(User $user, MaintenanceOrder $maintenanceOrder): bool
    {
        return $this->canManage($user) && $this->sameCompany($user, $maintenanceOrder);
    }
}
