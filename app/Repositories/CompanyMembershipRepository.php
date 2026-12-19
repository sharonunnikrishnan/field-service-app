<?php

namespace App\Repositories;

use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CompanyMembershipRepository
{
    /** @var list<string> */
    private const ALLOWED_SORT_FIELDS = ['id', 'status', 'created_at', 'name'];

    /**
     * Base query for active memberships belonging to active companies for a user.
     *
     * @return Builder<CompanyMembership>
     */
    protected function activeUserMembershipsQuery(int $userId): Builder
    {
        return CompanyMembership::query()
            ->with(['company', 'role.permissions'])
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
            ['slug' => CompanyRole::Owner->value],
            ['name' => CompanyRole::Owner->label()],
        );
    }

    /**
     * Build a company-scoped query supporting search, status/role filters, and allowlisted sorting.
     *
     * @return Builder<CompanyMembership>
     */
    public function queryForCompany(
        int $companyId,
        ?string $search = null,
        ?string $status = null,
        ?int $roleId = null,
        string $sortField = 'id',
        string $sortDirection = 'asc',
    ): Builder {
        $safeSortField = in_array($sortField, self::ALLOWED_SORT_FIELDS, true) ? $sortField : 'id';
        $safeDirection = strtolower($sortDirection) === 'desc' ? 'desc' : 'asc';
        $trimmedSearch = trim((string) $search);

        $query = CompanyMembership::query()
            ->with(['user', 'role'])
            ->where('company_id', $companyId)
            ->when($trimmedSearch !== '', function (Builder $query) use ($trimmedSearch): void {
                $term = '%'.$trimmedSearch.'%';

                $query->whereHas('user', function (Builder $userQuery) use ($term): void {
                    $userQuery->where(function (Builder $nested) use ($term): void {
                        $nested->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
                });
            })
            ->when(
                in_array($status, ['active', 'inactive'], true),
                fn (Builder $query): Builder => $query->where('status', $status),
            )
            ->when(
                $roleId !== null && $roleId > 0,
                fn (Builder $query): Builder => $query->where('role_id', $roleId),
            );

        if ($safeSortField === 'name') {
            $query->orderBy(
                User::query()
                    ->select('name')
                    ->whereColumn('users.id', 'company_memberships.user_id')
                    ->limit(1),
                $safeDirection,
            );
        } else {
            $query->orderBy($safeSortField, $safeDirection);
        }

        if ($safeSortField !== 'id') {
            $query->orderBy('id', 'asc');
        }

        return $query;
    }

    /**
     * Summarize active/inactive membership counts strictly within a single company.
     *
     * @return array{all: int, active: int, inactive: int}
     */
    public function getStatusCountsForCompany(int $companyId): array
    {
        $counts = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $active = (int) ($counts['active'] ?? 0);
        $inactive = (int) ($counts['inactive'] ?? 0);

        return [
            'all' => $active + $inactive,
            'active' => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Find a membership by ID or return null.
     */
    public function find(int $id): ?CompanyMembership
    {
        return CompanyMembership::query()->find($id);
    }

    /**
     * Find an existing membership in the specified company for a given user.
     */
    public function findByCompanyAndUser(int $companyId, int $userId): ?CompanyMembership
    {
        return CompanyMembership::query()
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Find a membership ensuring it belongs strictly to the specified company.
     */
    public function findOrFailForCompany(int $companyId, int $membershipId): CompanyMembership
    {
        return CompanyMembership::query()
            ->with(['user', 'role'])
            ->where('company_id', $companyId)
            ->findOrFail($membershipId);
    }

    /**
     * Count active memberships holding the Owner role within a company.
     */
    public function countActiveOwnersForCompany(int $companyId): int
    {
        return CompanyMembership::query()
            ->where('company_id', $companyId)
            ->active()
            ->whereHas('role', fn (Builder $query): Builder => $query->where('slug', CompanyRole::Owner->value))
            ->count();
    }

    /**
     * Update the role assigned to a company membership.
     */
    public function updateRole(CompanyMembership $membership, int $roleId): CompanyMembership
    {
        $membership->update(['role_id' => $roleId]);

        return $membership->refresh()->load(['user', 'role']);
    }

    /**
     * Update the status of a company membership.
     */
    public function updateStatus(CompanyMembership $membership, string $status): CompanyMembership
    {
        $membership->update(['status' => $status]);

        return $membership->refresh()->load(['user', 'role']);
    }

    /**
     * Delete a company membership record.
     */
    public function delete(CompanyMembership $membership): void
    {
        $membership->delete();
    }
}
