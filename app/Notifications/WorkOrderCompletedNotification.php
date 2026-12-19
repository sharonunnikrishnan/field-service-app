<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class WorkOrderCompletedNotification extends TenantNotification
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        public readonly int $workOrderId,
        public readonly string $title,
        public readonly ?string $customerName = null,
    ) {
        parent::__construct($companyId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->mailSubject("Work Order Completed: {$this->title}", $this->companyName))
            ->line("Work Order #{$this->workOrderId} ({$this->title}) has been marked as completed.");

        if (filled($this->customerName)) {
            $mail->line("Customer: {$this->customerName}");
        }

        return $mail->action('Review Work Orders', $this->workspaceActionUrl('work-orders.index'));
    }
}
