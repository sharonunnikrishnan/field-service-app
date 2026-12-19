<?php

namespace App\Policies\Concerns;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesTenantResources
{
    protected function companyContext(): CompanyContextService
    {
        return app(CompanyContextService::class);
    }

    protected function activeVerifiedMembership(User $user): ?CompanyMembership
    {
        if (! $user->isActive()) {
            return null;
        }

        $membership = $this->companyContext()->membership($user);

        if (! $membership instanceof CompanyMembership || ! $membership->isActive()) {
            return null;
        }

        $company = $membership->company;

        if (! $company instanceof Company || ! $company->isActive()) {
            return null;
        }

        return $membership;
    }

    protected function hasActiveCompanyAccess(User $user, ?Company $company = null): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($company === null) {
            return $this->activeVerifiedMembership($user) !== null;
        }

        return $company->isActive()
            && $this->companyContext()->belongsToCompany($company->id, $user);
    }

    protected function allowsCompanyPermission(User $user, SystemPermission $permission): bool
    {
        if ($this->activeVerifiedMembership($user) === null) {
            return false;
        }

        return $this->companyContext()->hasPermission($permission, $user);
    }

    /**
     * @param  list<SystemPermission>  $permissions
     */
    protected function allowsAnyCompanyPermission(User $user, array $permissions): bool
    {
        if ($this->activeVerifiedMembership($user) === null) {
            return false;
        }

        return $this->companyContext()->hasAnyPermission($permissions, $user);
    }

    protected function allowsForCompany(User $user, SystemPermission $permission, int $companyId): bool
    {
        $membership = $this->activeVerifiedMembership($user);

        if ($membership === null || $membership->company_id !== $companyId) {
            return false;
        }

        return $this->companyContext()->hasPermission($permission, $user);
    }

    protected function allowsCompanyRecordPermission(User $user, SystemPermission $permission, Model $record): bool
    {
        $recordCompanyId = $record->getAttribute('company_id');

        if (! is_numeric($recordCompanyId)) {
            return false;
        }

        return $this->allowsForCompany($user, $permission, (int) $recordCompanyId);
    }

    /**
     * @param  list<SystemPermission>  $permissions
     */
    protected function allowsAnyCompanyRecordPermission(User $user, array $permissions, Model $record): bool
    {
        $membership = $this->activeVerifiedMembership($user);
        $recordCompanyId = $record->getAttribute('company_id');

        if ($membership === null || ! is_numeric($recordCompanyId) || (int) $recordCompanyId !== $membership->company_id) {
            return false;
        }

        return $this->allowsAnyCompanyPermission($user, $permissions);
    }

    protected function allowsRelatedCompanyRecordPermission(
        User $user,
        SystemPermission $permission,
        ?Model $parentRecord,
    ): bool {
        if (! $parentRecord instanceof Model) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, $permission, $parentRecord);
    }

    /**
     * @param  list<SystemPermission>  $permissions
     */
    protected function allowsAnyRelatedCompanyRecordPermission(
        User $user,
        array $permissions,
        ?Model $parentRecord,
    ): bool {
        if (! $parentRecord instanceof Model) {
            return false;
        }

        return $this->allowsAnyCompanyRecordPermission($user, $permissions, $parentRecord);
    }

    protected function allowsConsistentChildRecordPermission(
        User $user,
        SystemPermission $permission,
        Model $record,
        ?Model $parentRecord,
    ): bool {
        return $this->allowsCompanyRecordPermission($user, $permission, $record)
            && $this->allowsRelatedCompanyRecordPermission($user, $permission, $parentRecord);
    }

    /**
     * @param  list<SystemPermission>  $permissions
     */
    protected function allowsAnyConsistentChildRecordPermission(
        User $user,
        array $permissions,
        Model $record,
        ?Model $parentRecord,
    ): bool {
        return $this->allowsAnyCompanyRecordPermission($user, $permissions, $record)
            && $this->allowsAnyRelatedCompanyRecordPermission($user, $permissions, $parentRecord);
    }

    protected function activeRoleIsOwner(User $user): bool
    {
        return $this->activeVerifiedMembership($user)?->role?->companyRole() === CompanyRole::Owner;
    }

    /**
     * Check whether a record's status matches one of the protected lifecycle states.
     *
     * @param  list<string>  $statuses
     */
    protected function recordHasStatus(Model $record, array $statuses): bool
    {
        $status = $record->getAttribute('status');

        return is_string($status) && in_array($status, $statuses, true);
    }
}
