<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Asset;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class AssetPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::AssetsView,
            SystemPermission::AssetsManage,
        ]);
    }

    public function view(User $user, Asset $asset): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::AssetsView,
            SystemPermission::AssetsManage,
        ], $asset);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::AssetsManage);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::AssetsManage, $asset);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::AssetsManage, $asset);
    }
}
