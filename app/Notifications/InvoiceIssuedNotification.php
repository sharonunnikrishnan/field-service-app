<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class InvoiceIssuedNotification extends TenantNotification
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        public readonly string $invoiceNumber,
        public readonly string $customerName,
        public readonly string $totalAmount,
        public readonly ?string $dueDate = null,
    ) {
        parent::__construct($companyId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->mailSubject("Invoice {$this->invoiceNumber} Issued", $this->companyName))
            ->greeting("Hello {$this->customerName},")
            ->line("A new invoice ({$this->invoiceNumber}) has been issued by {$this->companyName}.")
            ->line("Total Amount: {$this->totalAmount}");

        if (filled($this->dueDate)) {
            $mail->line("Due Date: {$this->dueDate}");
        }

        return $mail->line('Thank you for your business.');
    }
}
