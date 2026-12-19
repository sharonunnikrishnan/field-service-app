<?php

namespace App\Listeners;

use App\Events\InvoiceIssued;
use App\Notifications\InvoiceIssuedNotification;

class SendInvoiceIssuedNotification extends TenantEventListener
{
    public function handle(InvoiceIssued $event): void
    {
        $invoice = $event->invoice->loadMissing(['company', 'customer']);

        if ($invoice->company_id !== $event->companyId || $invoice->customer === null) {
            return;
        }

        $notified = $this->notifyCustomerEmail(
            $invoice->customer->email,
            new InvoiceIssuedNotification(
                companyId: $event->companyId,
                companyName: $this->resolveCompanyName($invoice->company),
                invoiceNumber: $invoice->invoice_number,
                customerName: $invoice->customer->name,
                totalAmount: number_format((float) $invoice->total_amount, 2),
                dueDate: $this->formatEventDate($invoice->due_date),
            ),
        );

        if ($notified) {
            $this->logEvent($event, 'Invoice issued customer notification sent.', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ]);
        }
    }
}
