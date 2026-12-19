<?php

namespace App\Services;

use App\Enums\SystemPermission;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Repositories\CompanyMembershipRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use RuntimeException;

class CompanyContextService
{
    public const SESSION_KEY = 'active_company_id';

    protected ?CompanyMembership $resolvedMembership = null;

    protected ?int $resolvedUserId = null;

    protected bool $hasResolved = false;

    /** @var EloquentCollection<int, CompanyMembership>|null */
    protected ?EloquentCollection $resolvedAccessibleMemberships = null;

    protected ?int $resolvedAccessibleUserId = null;

    public function __construct(
        protected readonly CompanyMembershipRepository $membershipRepository,
    ) {}

    /**
     * Resolve and memoize the active company membership for the authenticated (or given) user.
     */
    public function resolve(?User $user = null): ?CompanyMembership
    {
        $user ??= Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            $this->clear();

            return null;
        }

        if ($this->hasResolved && $this->resolvedUserId === $user->id) {
            return $this->resolvedMembership;
        }

        $membership = null;
        $sessionCompanyId = Session::get(self::SESSION_KEY);

        if (is_numeric($sessionCompanyId) && (int) $sessionCompanyId > 0) {
            $membership = $this->membershipRepository->findActiveMembershipForUser(
                $user->id,
                (int) $sessionCompanyId,
            );

            if ($membership === null) {
                Session::forget(self::SESSION_KEY);
            }
        }

        if ($membership === null) {
            $membership = $this->membershipRepository->findFirstActiveMembershipForUser($user->id);

            if ($membership !== null) {
                Session::put(self::SESSION_KEY, $membership->company_id);
            }
        }

        $this->cacheResolvedMembership($user->id, $membership);

        return $this->resolvedMembership;
    }

    /**
     * Force-refresh and verify the active company membership directly against the database.
     */
    public function resolveFresh(?User $user = null): ?CompanyMembership
    {
        $this->clear();

        return $this->resolve($user);
    }

    /**
     * Verify in the database that a user holds an active membership for an active company.
     */
    public function verifyActiveMembership(User $user, int $companyId): ?CompanyMembership
    {
        if (! $user->isActive() || $companyId <= 0) {
            return null;
        }

        return $this->membershipRepository->findActiveMembershipForUser($user->id, $companyId);
    }

    /**
     * Verify membership for an explicit target company and activate it without fallback.
     */
    public function resolveForVerifiedCompany(User $user, int $companyId): ?CompanyMembership
    {
        $membership = $this->verifyActiveMembership($user, $companyId);

        if ($membership === null) {
            $this->clear();

            return null;
        }

        Session::put(self::SESSION_KEY, $membership->company_id);

        return $this->cacheResolvedMembership($user->id, $membership, invalidateAccessible: true);
    }

    public function hasCompany(?User $user = null): bool
    {
        return $this->resolve($user) !== null;
    }

    public function needsCompanyOnboarding(?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            return false;
        }

        return ! $this->hasCompany($user);
    }

    public function membership(?User $user = null): ?CompanyMembership
    {
        return $this->resolve($user);
    }

    public function company(?User $user = null): ?Company
    {
        return $this->resolve($user)?->company;
    }

    public function companyId(?User $user = null): ?int
    {
        return $this->resolve($user)?->company_id;
    }

    public function role(?User $user = null): ?Role
    {
        return $this->resolve($user)?->role;
    }

    /**
     * Get all permission slugs granted in the user's active company context.
     *
     * @return list<string>
     */
    public function permissionSlugs(?User $user = null): array
    {
        $role = $this->role($user);

        if (! $role instanceof Role) {
            return [];
        }

        return $role->permissionSlugs();
    }

    public function hasPermission(SystemPermission|string $permission, ?User $user = null): bool
    {
        $role = $this->role($user);

        if (! $role instanceof Role) {
            return false;
        }

        return $role->hasPermission($permission);
    }

    /**
     * @param  list<SystemPermission|string>  $permissions
     */
    public function hasAnyPermission(array $permissions, ?User $user = null): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission, $user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<SystemPermission|string>  $permissions
     */
    public function hasAllPermissions(array $permissions, ?User $user = null): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->hasPermission($permission, $user)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Authorize an active-company permission or throw an AuthorizationException (HTTP 403).
     *
     * @throws AuthorizationException
     */
    public function authorizePermission(
        SystemPermission|string $permission,
        ?User $user = null,
        string $message = 'You do not have permission to perform this action.',
    ): void {
        if (! $this->hasPermission($permission, $user)) {
            throw new AuthorizationException($message);
        }
    }

    public function requireMembership(?User $user = null): CompanyMembership
    {
        $membership = $this->resolve($user);

        if ($membership === null) {
            throw new RuntimeException('No active company context is available.');
        }

        return $membership;
    }

    public function requireCompany(?User $user = null): Company
    {
        $company = $this->requireMembership($user)->company;

        if (! $company instanceof Company) {
            throw new RuntimeException('Active company record could not be loaded.');
        }

        return $company;
    }

    public function requireCompanyId(?User $user = null): int
    {
        return $this->requireMembership($user)->company_id;
    }

    /**
     * Get all active memberships (with active companies and roles) accessible to the user.
     *
     * @return EloquentCollection<int, CompanyMembership>
     */
    public function accessibleMemberships(?User $user = null): EloquentCollection
    {
        $user ??= Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            /** @var EloquentCollection<int, CompanyMembership> $empty */
            $empty = new EloquentCollection;

            return $empty;
        }

        if ($this->resolvedAccessibleMemberships !== null && $this->resolvedAccessibleUserId === $user->id) {
            return $this->resolvedAccessibleMemberships;
        }

        $this->resolvedAccessibleMemberships = $this->membershipRepository->getActiveMembershipsForUser($user->id);
        $this->resolvedAccessibleUserId = $user->id;

        return $this->resolvedAccessibleMemberships;
    }

    /**
     * Get all active companies accessible to the user.
     *
     * @return EloquentCollection<int, Company>
     */
    public function accessibleCompanies(?User $user = null): EloquentCollection
    {
        /** @var EloquentCollection<int, Company> $companies */
        $companies = new EloquentCollection;

        foreach ($this->accessibleMemberships($user) as $membership) {
            if ($membership->company instanceof Company) {
                $companies->push($membership->company);
            }
        }

        return $companies;
    }

    public function hasMultipleCompanies(?User $user = null): bool
    {
        return $this->accessibleMemberships($user)->count() > 1;
    }

    public function membershipForCompany(int $companyId, ?User $user = null): ?CompanyMembership
    {
        if ($companyId <= 0) {
            return null;
        }

        return $this->accessibleMemberships($user)
            ->first(fn (CompanyMembership $membership): bool => $membership->company_id === $companyId);
    }

    public function belongsToCompany(int $companyId, ?User $user = null): bool
    {
        return $this->membershipForCompany($companyId, $user) !== null;
    }

    /**
     * Switch the authenticated (or given) user's active company to an authorized active company.
     *
     * @throws RuntimeException If no active authenticated user is available.
     * @throws InvalidArgumentException If the user lacks an active membership for an active target company.
     */
    public function switchCompany(int $companyId, ?User $user = null): CompanyMembership
    {
        $user ??= Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            throw new RuntimeException('An active authenticated user is required to switch companies.');
        }

        if ($companyId <= 0) {
            throw new InvalidArgumentException('The selected company is invalid.');
        }

        $membership = $this->verifyActiveMembership($user, $companyId);

        if ($membership === null) {
            throw new InvalidArgumentException('The selected company is not accessible to the current user.');
        }

        Session::put(self::SESSION_KEY, $membership->company_id);

        $this->cacheResolvedMembership($user->id, $membership, invalidateAccessible: true);

        return $membership;
    }

    protected function cacheResolvedMembership(
        int $userId,
        ?CompanyMembership $membership,
        bool $invalidateAccessible = false,
    ): ?CompanyMembership {
        $this->resolvedMembership = $membership;
        $this->resolvedUserId = $userId;
        $this->hasResolved = true;

        if ($invalidateAccessible) {
            $this->resolvedAccessibleMemberships = null;
            $this->resolvedAccessibleUserId = null;
        }

        return $membership;
    }

    /**
     * Clear the request-scoped company context cache (and optionally the session selection).
     */
    public function clear(bool $forgetSession = false): void
    {
        $this->resolvedMembership = null;
        $this->resolvedUserId = null;
        $this->hasResolved = false;
        $this->resolvedAccessibleMemberships = null;
        $this->resolvedAccessibleUserId = null;

        if ($forgetSession) {
            Session::forget(self::SESSION_KEY);
        }
    }
}
