<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\PurchaseReceivingItem;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class PurchaseReceivingItemPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, PurchaseReceivingItem $purchaseReceivingItem): bool
    {
        return $this->allowsAnyRelatedCompanyRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $purchaseReceivingItem->purchaseReceiving);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, PurchaseReceivingItem $purchaseReceivingItem): bool
    {
        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $purchaseReceivingItem->purchaseReceiving,
        );
    }

    public function delete(User $user, PurchaseReceivingItem $purchaseReceivingItem): bool
    {
        $receiving = $purchaseReceivingItem->purchaseReceiving;

        if ($receiving !== null && $this->recordHasStatus($receiving, ['received'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $receiving,
        );
    }
}
