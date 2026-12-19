<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\InventoryItem;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class InventoryItemPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::InventoryView,
            SystemPermission::InventoryManage,
        ]);
    }

    public function view(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::InventoryView,
            SystemPermission::InventoryManage,
        ], $inventoryItem);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::InventoryManage);
    }

    public function update(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::InventoryManage, $inventoryItem);
    }

    public function delete(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::InventoryManage, $inventoryItem);
    }
}
