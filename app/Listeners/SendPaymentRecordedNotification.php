<?php

namespace App\Listeners;

use App\Events\CustomerPaymentRecorded;
use App\Notifications\PaymentRecordedNotification;

class SendPaymentRecordedNotification extends TenantEventListener
{
    public function handle(CustomerPaymentRecorded $event): void
    {
        $payment = $event->payment->loadMissing(['company', 'customer', 'invoice']);

        if ($payment->company_id !== $event->companyId || $payment->customer === null || $payment->invoice === null) {
            return;
        }

        $notified = $this->notifyCustomerEmail(
            $payment->customer->email,
            new PaymentRecordedNotification(
                companyId: $event->companyId,
                companyName: $this->resolveCompanyName($payment->company),
                invoiceNumber: $payment->invoice->invoice_number,
                customerName: $payment->customer->name,
                amount: number_format((float) $payment->amount, 2),
                paymentMethod: $payment->payment_method,
                paymentDate: (string) $this->formatEventDate($payment->payment_date),
                reference: $payment->reference,
            ),
        );

        if ($notified) {
            $this->logEvent($event, 'Customer payment receipt notification sent.', [
                'customer_payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
            ]);
        }
    }
}
