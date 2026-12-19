<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\ServiceLocation;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class ServiceLocationPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::CustomersView,
            SystemPermission::CustomersManage,
        ]);
    }

    public function view(User $user, ServiceLocation $serviceLocation): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::CustomersView,
            SystemPermission::CustomersManage,
        ], $serviceLocation, $serviceLocation->customer);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::CustomersManage);
    }

    public function update(User $user, ServiceLocation $serviceLocation): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::CustomersManage,
            $serviceLocation,
            $serviceLocation->customer,
        );
    }

    public function delete(User $user, ServiceLocation $serviceLocation): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::CustomersManage,
            $serviceLocation,
            $serviceLocation->customer,
        );
    }
}
