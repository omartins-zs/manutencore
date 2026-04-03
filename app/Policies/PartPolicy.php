<?php

namespace App\Policies;

use App\Models\Part;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class PartPolicy
{
    use ChecksCompanyAccess;

    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Part $part): bool
    {
        return $this->sameCompany($user, $part);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Part $part): bool
    {
        return $this->sameCompany($user, $part) && $this->canManage($user);
    }

    public function delete(User $user, Part $part): bool
    {
        return $this->sameCompany($user, $part) && $this->canManage($user);
    }

    public function adjustStock(User $user, Part $part): bool
    {
        return $this->sameCompany($user, $part) && $this->canUpdateOperationalData($user);
    }
}
