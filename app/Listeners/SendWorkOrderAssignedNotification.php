<?php

namespace App\Listeners;

use App\Events\WorkOrderAssigned;
use App\Notifications\WorkOrderAssignedNotification;

class SendWorkOrderAssignedNotification extends TenantEventListener
{
    public function handle(WorkOrderAssigned $event): void
    {
        $workOrder = $event->workOrder->loadMissing(['company', 'customer', 'serviceLocation']);

        if ($workOrder->company_id !== $event->companyId) {
            return;
        }

        $notified = $this->notifyActiveCompanyUser(
            $event->companyId,
            $event->technicianUserId,
            new WorkOrderAssignedNotification(
                companyId: $event->companyId,
                companyName: $this->resolveCompanyName($workOrder->company),
                workOrderId: $workOrder->id,
                title: $workOrder->title,
                priority: $workOrder->priority,
                customerName: $workOrder->customer?->name,
                locationName: $workOrder->serviceLocation?->name,
                scheduledStart: $this->formatEventDate($workOrder->scheduled_start, withTime: true),
            ),
        );

        if ($notified) {
            $this->logEvent($event, 'Work order assignment notification sent.', [
                'work_order_id' => $workOrder->id,
                'technician_user_id' => $event->technicianUserId,
            ]);
        }
    }
}
