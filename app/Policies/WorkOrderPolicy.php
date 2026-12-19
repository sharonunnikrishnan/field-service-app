<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\Concerns\AuthorizesTenantResources;

class WorkOrderPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::WorkOrdersView);
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::WorkOrdersView, $workOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::WorkOrdersCreate);
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::WorkOrdersEdit, $workOrder);
    }

    public function delete(User $user, WorkOrder $workOrder): bool
    {
        if ($this->recordHasStatus($workOrder, ['completed'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::WorkOrdersDelete, $workOrder);
    }

    public function assign(User $user, WorkOrder $workOrder): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::WorkOrdersAssign, $workOrder);
    }
}
