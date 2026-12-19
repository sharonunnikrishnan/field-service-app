<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\CustomerPayment;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class CustomerPaymentPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PaymentsView,
            SystemPermission::PaymentsRecord,
        ]);
    }

    public function view(User $user, CustomerPayment $customerPayment): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::PaymentsView,
            SystemPermission::PaymentsRecord,
        ], $customerPayment);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PaymentsRecord);
    }

    public function update(User $user, CustomerPayment $customerPayment): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::PaymentsRecord, $customerPayment);
    }

    public function delete(User $user, CustomerPayment $customerPayment): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::PaymentsRecord, $customerPayment);
    }
}
