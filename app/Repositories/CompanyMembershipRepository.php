<?php

namespace App\Repositories;

use App\Models\CompanyMembership;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CompanyMembershipRepository
{
    /**
     * Base query for active memberships belonging to active companies for a user.
     *
     * @return Builder<CompanyMembership>
     */
    protected function activeUserMembershipsQuery(int $userId): Builder
    {
        return CompanyMembership::query()
            ->with(['company', 'role'])
            ->active()
            ->where('user_id', $userId)
            ->whereHas('company', fn (Builder $query) => $query->active());
    }

    /**
     * Find an active membership for a specific user and company.
     */
    public function findActiveMembershipForUser(int $userId, int $companyId): ?CompanyMembership
    {
        return $this->activeUserMembershipsQuery($userId)
            ->where('company_id', $companyId)
            ->first();
    }

    /**
     * Find the deterministic first active membership for a user.
     */
    public function findFirstActiveMembershipForUser(int $userId): ?CompanyMembership
    {
        return $this->activeUserMembershipsQuery($userId)
            ->orderBy('id')
            ->first();
    }

    /**
     * Get all active memberships (with active companies and roles) for a user.
     *
     * @return Collection<int, CompanyMembership>
     */
    public function getActiveMembershipsForUser(int $userId): Collection
    {
        return $this->activeUserMembershipsQuery($userId)
            ->orderBy('id')
            ->get();
    }

    /**
     * Create a new company membership record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CompanyMembership
    {
        return CompanyMembership::query()->create($attributes);
    }

    /**
     * Find or create the owner role for newly created companies.
     */
    public function findOrCreateOwnerRole(): Role
    {
        return Role::query()->firstOrCreate(
            ['slug' => 'owner'],
            ['name' => 'Owner'],
        );
    }
}
