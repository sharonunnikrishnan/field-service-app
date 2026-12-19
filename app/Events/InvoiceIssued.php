<?php

namespace App\Events;

use App\Models\Invoice;

class InvoiceIssued extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly Invoice $invoice,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
