<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Customer;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class CustomerPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::CustomersView,
            SystemPermission::CustomersManage,
        ]);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::CustomersView,
            SystemPermission::CustomersManage,
        ], $customer);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::CustomersManage);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::CustomersManage, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::CustomersManage, $customer);
    }
}
