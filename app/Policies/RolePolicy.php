<?php

namespace App\Policies;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\Role;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class RolePolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->isSystemRole() || $role->memberships()->exists()) {
            return false;
        }

        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function managePermissions(User $user, Role $role): bool
    {
        if ($role->companyRole() === CompanyRole::Owner) {
            return false;
        }

        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }
}
