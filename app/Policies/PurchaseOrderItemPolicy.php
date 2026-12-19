<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class PurchaseOrderItemPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $this->allowsAnyRelatedCompanyRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $purchaseOrderItem->purchaseOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        $purchaseOrder = $purchaseOrderItem->purchaseOrder;

        if ($purchaseOrder !== null && $this->recordHasStatus($purchaseOrder, ['received', 'cancelled'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $purchaseOrder,
        );
    }

    public function delete(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        $purchaseOrder = $purchaseOrderItem->purchaseOrder;

        if ($purchaseOrder !== null && $this->recordHasStatus($purchaseOrder, ['received', 'partially_received', 'cancelled'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $purchaseOrder,
        );
    }
}
