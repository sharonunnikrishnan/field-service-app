<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\InventoryTransaction;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class InventoryTransactionPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::InventoryView,
            SystemPermission::InventoryManage,
        ]);
    }

    public function view(User $user, InventoryTransaction $inventoryTransaction): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::InventoryView,
            SystemPermission::InventoryManage,
        ], $inventoryTransaction, $inventoryTransaction->inventoryItem);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::InventoryManage);
    }

    public function update(User $user, InventoryTransaction $inventoryTransaction): bool
    {
        return false;
    }

    public function delete(User $user, InventoryTransaction $inventoryTransaction): bool
    {
        return false;
    }
}
