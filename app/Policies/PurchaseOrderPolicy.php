<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class PurchaseOrderPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $purchaseOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        if ($this->recordHasStatus($purchaseOrder, ['received', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $purchaseOrder);
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        if ($this->recordHasStatus($purchaseOrder, ['received', 'partially_received', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $purchaseOrder);
    }
}
