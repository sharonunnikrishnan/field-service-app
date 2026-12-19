<?php

namespace App\Events;

use App\Models\CustomerPayment;

class CustomerPaymentRecorded extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly CustomerPayment $payment,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
