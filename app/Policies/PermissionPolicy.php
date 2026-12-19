<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Permission;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class PermissionPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function view(User $user, Permission $permission): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function update(User $user, Permission $permission): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }

    public function delete(User $user, Permission $permission): bool
    {
        if ($permission->isSystemPermission() || $permission->roles()->exists()) {
            return false;
        }

        return $this->allowsCompanyPermission($user, SystemPermission::RolesManage);
    }
}
