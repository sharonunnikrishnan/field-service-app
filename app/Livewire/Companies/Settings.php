<?php

namespace App\Livewire\Companies;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\HandlesTenantExceptions;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Concerns\ValidatesTenantForms;
use App\Services\CompanyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Company Profile')]
class Settings extends Component
{
    use DispatchesTenantEvents;
    use HandlesTenantExceptions;
    use InteractsWithCompanyContext;
    use NotifiesUsers;
    use ValidatesTenantForms;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $state = '';

    public string $country = 'India';

    public function mount(): void
    {
        $company = $this->currentCompany();
        $this->authorize('manageSettings', $company);

        $this->name = $company->name;
        $this->email = (string) ($company->email ?? '');
        $this->phone = (string) ($company->phone ?? '');
        $this->address = (string) ($company->address ?? '');
        $this->city = (string) ($company->city ?? '');
        $this->state = (string) ($company->state ?? '');
        $this->country = $company->country !== '' ? $company->country : 'India';
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'name' => $this->shortTextRules(),
            'email' => $this->emailFieldRules(),
            'phone' => $this->phoneFieldRules(),
            'address' => $this->notesRules(max: 1000),
            'city' => $this->shortTextRules(required: false, max: 100),
            'state' => $this->shortTextRules(required: false, max: 100),
            'country' => $this->shortTextRules(max: 100),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return array_merge($this->baseValidationAttributes(), [
            'name' => 'company name',
            'email' => 'company email',
        ]);
    }

    public function save(CompanyService $companyService): void
    {
        $company = $this->currentCompany();
        $this->authorize('manageSettings', $company);

        $validated = $this->validate();

        $this->runTenantAction(function () use ($companyService, $company, $validated): void {
            $updated = $companyService->updateProfile($company->id, $validated);

            $this->name = $updated->name;
            $this->email = (string) ($updated->email ?? '');
            $this->phone = (string) ($updated->phone ?? '');
            $this->address = (string) ($updated->address ?? '');
            $this->city = (string) ($updated->city ?? '');
            $this->state = (string) ($updated->state ?? '');
            $this->country = $updated->country;

            $this->dispatchRecordSaved('company', $updated->id);
            $this->notifySuccess(
                __('Company profile updated for :company.', ['company' => $updated->name]),
            );
        });
    }

    public function render(): View
    {
        $company = $this->currentCompany();
        $this->authorize('manageSettings', $company);

        return view('livewire.companies.settings', [
            'company' => $company,
        ]);
    }
}
