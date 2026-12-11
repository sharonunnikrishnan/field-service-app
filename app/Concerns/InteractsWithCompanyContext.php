<?php

namespace App\Concerns;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Services\CompanyContextService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

trait InteractsWithCompanyContext
{
    protected function companyContext(): CompanyContextService
    {
        return app(CompanyContextService::class);
    }

    protected function hasActiveCompany(): bool
    {
        return $this->companyContext()->hasCompany();
    }

    protected function needsCompanyOnboarding(): bool
    {
        return $this->companyContext()->needsCompanyOnboarding();
    }

    protected function currentMembership(): CompanyMembership
    {
        return $this->companyContext()->requireMembership();
    }

    protected function currentCompany(): Company
    {
        return $this->companyContext()->requireCompany();
    }

    protected function currentCompanyId(): int
    {
        return $this->companyContext()->requireCompanyId();
    }

    protected function currentRole(): ?Role
    {
        return $this->companyContext()->role();
    }

    /**
     * @return EloquentCollection<int, CompanyMembership>
     */
    protected function accessibleMemberships(): EloquentCollection
    {
        return $this->companyContext()->accessibleMemberships();
    }

    /**
     * @return EloquentCollection<int, Company>
     */
    protected function accessibleCompanies(): EloquentCollection
    {
        return $this->companyContext()->accessibleCompanies();
    }

    protected function hasMultipleCompanies(): bool
    {
        return $this->companyContext()->hasMultipleCompanies();
    }

    protected function belongsToCompany(int $companyId): bool
    {
        return $this->companyContext()->belongsToCompany($companyId);
    }
}
