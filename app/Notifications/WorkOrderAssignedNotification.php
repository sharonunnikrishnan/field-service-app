<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class WorkOrderAssignedNotification extends TenantNotification
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        public readonly int $workOrderId,
        public readonly string $title,
        public readonly string $priority,
        public readonly ?string $customerName = null,
        public readonly ?string $locationName = null,
        public readonly ?string $scheduledStart = null,
    ) {
        parent::__construct($companyId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->mailSubject("Work Order Assigned: {$this->title}", $this->companyName))
            ->line("You have been assigned to Work Order #{$this->workOrderId}: {$this->title}.")
            ->line('Priority: '.ucfirst($this->priority));

        if (filled($this->customerName)) {
            $mail->line("Customer: {$this->customerName}");
        }

        if (filled($this->locationName)) {
            $mail->line("Service Location: {$this->locationName}");
        }

        if (filled($this->scheduledStart)) {
            $mail->line("Scheduled Start: {$this->scheduledStart}");
        }

        return $mail->action('View Work Orders', $this->workspaceActionUrl('work-orders.index'));
    }
}
