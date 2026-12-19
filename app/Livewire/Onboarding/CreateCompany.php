<?php

namespace App\Livewire\Onboarding;

use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Concerns\ValidatesTenantForms;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyOnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Create Company')]
class CreateCompany extends Component
{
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
        $this->authorize('create', Company::class);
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

    public function createCompany(CompanyOnboardingService $onboardingService): void
    {
        $this->authorize('create', Company::class);

        $validated = $this->validate();

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $membership = $onboardingService->createCompanyForUser($user, $validated);

        $companyName = $membership->company instanceof Company
            ? $membership->company->name
            : $this->name;

        $this->notifySuccess(
            __(':company workspace is ready.', ['company' => $companyName]),
        );

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.onboarding.create-company', [
            'hasActiveCompany' => $this->hasActiveCompany(),
        ]);
    }
}
