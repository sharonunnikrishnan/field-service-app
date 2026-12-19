<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class CompanyRoleAssignedNotification extends TenantNotification
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        public readonly string $roleName,
    ) {
        parent::__construct($companyId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->mailSubject("Workspace Role Updated: {$this->roleName}", $this->companyName))
            ->line("Your role in {$this->companyName} has been updated to {$this->roleName}.")
            ->action('Open Workspace', $this->workspaceActionUrl('dashboard'));
    }
}
