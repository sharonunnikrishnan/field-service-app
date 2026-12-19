<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class PaymentRecordedNotification extends TenantNotification
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        public readonly string $invoiceNumber,
        public readonly string $customerName,
        public readonly string $amount,
        public readonly string $paymentMethod,
        public readonly string $paymentDate,
        public readonly ?string $reference = null,
    ) {
        parent::__construct($companyId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->mailSubject("Payment Receipt for {$this->invoiceNumber}", $this->companyName))
            ->greeting("Hello {$this->customerName},")
            ->line("We received your payment of {$this->amount} toward invoice {$this->invoiceNumber}.")
            ->line("Payment Date: {$this->paymentDate}")
            ->line('Payment Method: '.ucfirst(str_replace('_', ' ', $this->paymentMethod)));

        if (filled($this->reference)) {
            $mail->line("Reference: {$this->reference}");
        }

        return $mail->line('Thank you for your prompt payment.');
    }
}
