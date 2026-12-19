<?php

namespace App\Policies;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;
use App\Repositories\CompanyMembershipRepository;

class CompanyMembershipPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::UsersView,
            SystemPermission::RolesManage,
        ]);
    }

    public function view(User $user, CompanyMembership $companyMembership): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::UsersView,
            SystemPermission::RolesManage,
        ], $companyMembership);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::UsersCreate);
    }

    public function update(User $user, CompanyMembership $companyMembership): bool
    {
        if (! $this->allowsCompanyRecordPermission($user, SystemPermission::UsersEdit, $companyMembership)) {
            return false;
        }

        if ($companyMembership->role?->companyRole() === CompanyRole::Owner && ! $this->activeRoleIsOwner($user)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, CompanyMembership $companyMembership): bool
    {
        if ($companyMembership->user_id === $user->id) {
            return false;
        }

        if (! $this->allowsCompanyRecordPermission($user, SystemPermission::UsersDelete, $companyMembership)) {
            return false;
        }

        if ($companyMembership->role?->companyRole() === CompanyRole::Owner) {
            if (! $this->activeRoleIsOwner($user)) {
                return false;
            }

            if (
                $companyMembership->isActive()
                && app(CompanyMembershipRepository::class)->countActiveOwnersForCompany($companyMembership->company_id) <= 1
            ) {
                return false;
            }
        }

        return true;
    }

    public function assignRole(User $user, CompanyMembership $companyMembership): bool
    {
        if (! $this->allowsCompanyRecordPermission($user, SystemPermission::RolesManage, $companyMembership)) {
            return false;
        }

        if ($companyMembership->role?->companyRole() === CompanyRole::Owner && ! $this->activeRoleIsOwner($user)) {
            return false;
        }

        return true;
    }
}
