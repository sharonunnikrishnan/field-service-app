<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\ServiceReport;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class ServiceReportPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::ServiceReportsView,
            SystemPermission::ServiceReportsCreate,
        ]);
    }

    public function view(User $user, ServiceReport $serviceReport): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::ServiceReportsView,
            SystemPermission::ServiceReportsCreate,
        ], $serviceReport, $serviceReport->workOrder);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::ServiceReportsCreate);
    }

    public function update(User $user, ServiceReport $serviceReport): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::ServiceReportsCreate,
            SystemPermission::WorkOrdersEdit,
        ], $serviceReport, $serviceReport->workOrder);
    }

    public function delete(User $user, ServiceReport $serviceReport): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::WorkOrdersDelete,
            $serviceReport,
            $serviceReport->workOrder,
        );
    }
}
