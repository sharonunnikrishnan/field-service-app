<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\Concerns\AuthorizesTenantResources;

class VendorPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::VendorsView,
            SystemPermission::VendorsManage,
        ]);
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::VendorsView,
            SystemPermission::VendorsManage,
        ], $vendor);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::VendorsManage);
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::VendorsManage, $vendor);
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::VendorsManage, $vendor);
    }
}
