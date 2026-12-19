<?php

namespace App\Listeners;

use App\Events\WorkOrderCompleted;
use App\Notifications\WorkOrderCompletedNotification;

class SendWorkOrderCompletedNotification extends TenantEventListener
{
    public function handle(WorkOrderCompleted $event): void
    {
        $workOrder = $event->workOrder->loadMissing(['company', 'customer']);

        if ($workOrder->company_id !== $event->companyId) {
            return;
        }

        if ($event->actorUserId !== null && $event->actorUserId === $workOrder->created_by_user_id) {
            return;
        }

        $notified = $this->notifyActiveCompanyUser(
            $event->companyId,
            $workOrder->created_by_user_id,
            new WorkOrderCompletedNotification(
                companyId: $event->companyId,
                companyName: $this->resolveCompanyName($workOrder->company),
                workOrderId: $workOrder->id,
                title: $workOrder->title,
                customerName: $workOrder->customer?->name,
            ),
        );

        if ($notified) {
            $this->logEvent($event, 'Work order completion notification sent.', [
                'work_order_id' => $workOrder->id,
                'recipient_user_id' => $workOrder->created_by_user_id,
            ]);
        }
    }
}
