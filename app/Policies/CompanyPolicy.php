<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Company;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class CompanyPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->hasActiveCompanyAccess($user);
    }

    public function view(User $user, Company $company): bool
    {
        return $this->hasActiveCompanyAccess($user, $company);
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function switch(User $user, Company $company): bool
    {
        return $this->hasActiveCompanyAccess($user, $company);
    }

    public function manageSettings(User $user, Company $company): bool
    {
        return $company->isActive()
            && $this->allowsForCompany($user, SystemPermission::CompanySettings, $company->id);
    }

    public function update(User $user, Company $company): bool
    {
        return $this->manageSettings($user, $company);
    }

    public function delete(User $user, Company $company): bool
    {
        return false;
    }
}
