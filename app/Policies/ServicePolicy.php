<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Service;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class ServicePolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::ServicesView,
            SystemPermission::ServicesManage,
        ]);
    }

    public function view(User $user, Service $service): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::ServicesView,
            SystemPermission::ServicesManage,
        ], $service);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::ServicesManage);
    }

    public function update(User $user, Service $service): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::ServicesManage, $service);
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::ServicesManage, $service);
    }
}
