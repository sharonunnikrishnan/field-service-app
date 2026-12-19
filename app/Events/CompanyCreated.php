<?php

namespace App\Events;

class CompanyCreated extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly string $companyName,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
