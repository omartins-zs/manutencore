<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class UserPolicy
{
    use ChecksCompanyAccess;

    public function viewAny(User $user): bool
    {
        return $user->company_id !== null && $this->canManage($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->sameCompany($user, $model) && $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->sameCompany($user, $model) && $this->canManage($user);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->sameCompany($user, $model) && $this->canManage($user);
    }
}
