<?php

namespace App\Livewire\Onboarding;

use App\Concerns\InteractsWithCompanyContext;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyOnboardingService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Create Company')]
class CreateCompany extends Component
{
    use InteractsWithCompanyContext;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $state = '';

    public string $country = 'India';

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
        ];
    }

    public function createCompany(CompanyOnboardingService $onboardingService): void
    {
        $validated = $this->validate();

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $membership = $onboardingService->createCompanyForUser($user, $validated);

        $companyName = $membership->company instanceof Company
            ? $membership->company->name
            : $this->name;

        Flux::toast(
            variant: 'success',
            text: __(':company workspace is ready.', ['company' => $companyName]),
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
