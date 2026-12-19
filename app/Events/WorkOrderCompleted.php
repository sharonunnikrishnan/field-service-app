<?php

namespace App\Events;

use App\Models\WorkOrder;

class WorkOrderCompleted extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly WorkOrder $workOrder,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
