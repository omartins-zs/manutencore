<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class CompanyPolicy
{
    use ChecksCompanyAccess;

    public function view(User $user, Company $company): bool
    {
        return $this->sameCompany($user, $company);
    }

    public function update(User $user, Company $company): bool
    {
        return $this->sameCompany($user, $company) && $this->canManage($user);
    }
}
