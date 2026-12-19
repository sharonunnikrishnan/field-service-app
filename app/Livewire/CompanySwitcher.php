<?php

namespace App\Livewire;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Exceptions\UnauthorizedCompanyAccessException;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Repositories\CompanyRepository;
use App\Services\CompanyContextService;
use App\Services\TenantLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Component;

class CompanySwitcher extends Component
{
    use DispatchesTenantEvents;
    use InteractsWithCompanyContext;
    use NotifiesUsers;

    public function switchCompany(
        int $companyId,
        CompanyContextService $contextService,
        ?CompanyRepository $companyRepository = null,
    ): void {
        $logService = app(TenantLogService::class);
        $targetCompany = ($companyRepository ?? app(CompanyRepository::class))->find($companyId);

        if (! $targetCompany instanceof Company || Gate::denies('switch', $targetCompany)) {
            $logService->securityWarning('Unauthorized company access blocked: livewire_switch_denied', [
                'user_id' => Auth::id(),
                'requested_company_id' => $companyId,
            ]);

            throw new UnauthorizedCompanyAccessException('You do not have access to the selected company.');
        }

        try {
            $membership = $contextService->switchCompany($companyId);
        } catch (InvalidArgumentException) {
            $logService->securityWarning('Unauthorized company access blocked: livewire_switch_denied', [
                'user_id' => Auth::id(),
                'requested_company_id' => $companyId,
            ]);

            throw new UnauthorizedCompanyAccessException('You do not have access to the selected company.');
        }

        $logService->shareTenantContext($membership, request());
        $logService->tenantAudit('Active company workspace switched.', [
            'user_id' => $membership->user_id,
            'company_id' => $membership->company_id,
            'role' => $membership->role?->slug,
        ], mirrorToDefault: false);

        $companyName = $membership->company instanceof Company
            ? $membership->company->name
            : __('selected company');

        $this->dispatchCompanySwitched($membership->company_id);

        $this->notifySuccess(
            __('Switched active company to :company.', ['company' => $companyName]),
        );

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    public function render(): View
    {
        /** @var Company|null $activeCompany */
        $activeCompany = $this->companyContext()->company();

        /** @var EloquentCollection<int, CompanyMembership> $memberships */
        $memberships = $this->accessibleMemberships();

        return view('livewire.company-switcher', [
            'activeCompany' => $activeCompany,
            'activeRole' => $this->currentRole(),
            'memberships' => $memberships,
            'hasMultipleCompanies' => $memberships->count() > 1,
        ]);
    }
}
