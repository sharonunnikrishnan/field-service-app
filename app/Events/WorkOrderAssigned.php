<?php

namespace App\Events;

use App\Models\WorkOrder;

class WorkOrderAssigned extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly WorkOrder $workOrder,
        public readonly int $technicianUserId,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
