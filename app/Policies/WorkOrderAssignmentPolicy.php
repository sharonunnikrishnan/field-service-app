<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use App\Policies\Concerns\AuthorizesTenantResources;

class WorkOrderAssignmentPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::WorkOrdersView,
            SystemPermission::WorkOrdersAssign,
        ]);
    }

    public function view(User $user, WorkOrderAssignment $workOrderAssignment): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::WorkOrdersView,
            SystemPermission::WorkOrdersAssign,
        ], $workOrderAssignment, $workOrderAssignment->workOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::WorkOrdersAssign);
    }

    public function update(User $user, WorkOrderAssignment $workOrderAssignment): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::WorkOrdersAssign,
            $workOrderAssignment,
            $workOrderAssignment->workOrder,
        );
    }

    public function delete(User $user, WorkOrderAssignment $workOrderAssignment): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::WorkOrdersAssign,
            $workOrderAssignment,
            $workOrderAssignment->workOrder,
        );
    }
}
