<?php

namespace App\Livewire;

use App\Concerns\InteractsWithCompanyContext;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Services\CompanyContextService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use InvalidArgumentException;
use Livewire\Component;

class CompanySwitcher extends Component
{
    use InteractsWithCompanyContext;

    public function switchCompany(int $companyId, CompanyContextService $contextService): void
    {
        try {
            $membership = $contextService->switchCompany($companyId);
        } catch (InvalidArgumentException) {
            abort(403, 'You do not have access to the selected company.');
        }

        $companyName = $membership->company instanceof Company
            ? $membership->company->name
            : __('selected company');

        Flux::toast(
            variant: 'success',
            text: __('Switched active company to :company.', ['company' => $companyName]),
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
