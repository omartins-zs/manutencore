<?php

namespace App\Policies;

use App\Models\MaintenancePlan;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class MaintenancePlanPolicy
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
    public function view(User $user, MaintenancePlan $maintenancePlan): bool
    {
        return $this->sameCompany($user, $maintenancePlan);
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
    public function update(User $user, MaintenancePlan $maintenancePlan): bool
    {
        return $this->sameCompany($user, $maintenancePlan) && $this->canManage($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MaintenancePlan $maintenancePlan): bool
    {
        return $this->sameCompany($user, $maintenancePlan) && $this->canManage($user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MaintenancePlan $maintenancePlan): bool
    {
        return $this->sameCompany($user, $maintenancePlan) && $this->canManage($user);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MaintenancePlan $maintenancePlan): bool
    {
        return false;
    }
}
