<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\PurchaseReceiving;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class PurchaseReceivingPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, PurchaseReceiving $purchaseReceiving): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $purchaseReceiving);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, PurchaseReceiving $purchaseReceiving): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $purchaseReceiving);
    }

    public function delete(User $user, PurchaseReceiving $purchaseReceiving): bool
    {
        if ($this->recordHasStatus($purchaseReceiving, ['received'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $purchaseReceiving);
    }
}
