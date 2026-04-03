<?php

namespace App\Policies\Concerns;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

trait ChecksCompanyAccess
{
    protected function sameCompany(User $user, object $model): bool
    {
        if ($model instanceof Company) {
            return $user->company_id === $model->id;
        }

        return isset($model->company_id) && $user->company_id === $model->company_id;
    }

    protected function canManage(User $user): bool
    {
        return in_array($user->role, [UserRole::OWNER, UserRole::ADMIN], true);
    }

    protected function canUpdateOperationalData(User $user): bool
    {
        return in_array(
            $user->role,
            [UserRole::OWNER, UserRole::ADMIN, UserRole::TECHNICIAN],
            true,
        );
    }
}
