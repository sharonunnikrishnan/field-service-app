<?php

namespace App\Events;

class CompanyMembershipRoleAssigned extends TenantDomainEvent
{
    public function __construct(
        int $companyId,
        public readonly int $membershipId,
        public readonly int $targetUserId,
        public readonly string $roleName,
        public readonly string $companyName,
        ?int $actorUserId = null,
    ) {
        parent::__construct($companyId, $actorUserId);
    }
}
