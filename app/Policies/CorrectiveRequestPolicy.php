<?php

namespace App\Policies;

use App\Models\CorrectiveRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksCompanyAccess;

class CorrectiveRequestPolicy
{
    use ChecksCompanyAccess;

    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, CorrectiveRequest $correctiveRequest): bool
    {
        return $this->sameCompany($user, $correctiveRequest);
    }

    public function create(User $user): bool
    {
        return $this->canUpdateOperationalData($user);
    }

    public function update(User $user, CorrectiveRequest $correctiveRequest): bool
    {
        return $this->sameCompany($user, $correctiveRequest) && $this->canUpdateOperationalData($user);
    }

    public function delete(User $user, CorrectiveRequest $correctiveRequest): bool
    {
        return $this->sameCompany($user, $correctiveRequest) && $this->canManage($user);
    }

    public function convert(User $user, CorrectiveRequest $correctiveRequest): bool
    {
        return $this->sameCompany($user, $correctiveRequest) && $this->canManage($user);
    }
}
