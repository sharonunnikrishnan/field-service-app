<?php

namespace App\Listeners;

use App\Events\CompanyMembershipRoleAssigned;
use App\Notifications\CompanyRoleAssignedNotification;

class SendCompanyRoleAssignedNotification extends TenantEventListener
{
    public function handle(CompanyMembershipRoleAssigned $event): void
    {
        if ($event->actorUserId !== null && $event->actorUserId === $event->targetUserId) {
            return;
        }

        $notified = $this->notifyActiveCompanyUser(
            $event->companyId,
            $event->targetUserId,
            new CompanyRoleAssignedNotification(
                companyId: $event->companyId,
                companyName: $event->companyName,
                roleName: $event->roleName,
            ),
        );

        if ($notified) {
            $this->logEvent($event, 'Company role assignment notification sent.', [
                'membership_id' => $event->membershipId,
                'target_user_id' => $event->targetUserId,
                'role_name' => $event->roleName,
            ]);
        }
    }
}
