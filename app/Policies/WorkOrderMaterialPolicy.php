<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\WorkOrderMaterial;
use App\Policies\Concerns\AuthorizesTenantResources;

class WorkOrderMaterialPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::WorkOrdersView,
            SystemPermission::WorkOrdersEdit,
        ]);
    }

    public function view(User $user, WorkOrderMaterial $workOrderMaterial): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::WorkOrdersView,
            SystemPermission::WorkOrdersEdit,
        ], $workOrderMaterial, $workOrderMaterial->workOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::WorkOrdersEdit);
    }

    public function update(User $user, WorkOrderMaterial $workOrderMaterial): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::WorkOrdersEdit,
            $workOrderMaterial,
            $workOrderMaterial->workOrder,
        );
    }

    public function delete(User $user, WorkOrderMaterial $workOrderMaterial): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::WorkOrdersEdit,
            $workOrderMaterial,
            $workOrderMaterial->workOrder,
        );
    }
}
