<?php

namespace App\Policies;

use App\Models\ChecklistTemplate;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class ChecklistTemplatePolicy
{
    use ChecksCompanyAccess;

    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, ChecklistTemplate $checklistTemplate): bool
    {
        return $this->sameCompany($user, $checklistTemplate);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, ChecklistTemplate $checklistTemplate): bool
    {
        return $this->sameCompany($user, $checklistTemplate) && $this->canManage($user);
    }

    public function delete(User $user, ChecklistTemplate $checklistTemplate): bool
    {
        return $this->sameCompany($user, $checklistTemplate) && $this->canManage($user);
    }
}
