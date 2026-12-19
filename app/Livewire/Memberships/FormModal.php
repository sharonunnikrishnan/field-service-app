<?php

namespace App\Livewire\Memberships;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\HandlesTenantExceptions;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Concerns\ValidatesTenantForms;
use App\Enums\CompanyRole;
use App\Livewire\LivewireEvents;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Services\CompanyMembershipService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class FormModal extends Component
{
    use DispatchesTenantEvents;
    use HandlesTenantExceptions;
    use InteractsWithCompanyContext;
    use NotifiesUsers;
    use ValidatesTenantForms;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public ?int $roleId = null;

    public string $status = 'active';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $existingUser = trim($this->email) !== ''
            ? app(UserRepository::class)->findByEmail($this->email)
            : null;

        return [
            'email' => $this->emailFieldRules(required: true),
            'name' => $this->shortTextRules(required: $existingUser === null, max: 120),
            'phone' => $this->phoneFieldRules(),
            'password' => $existingUser === null
                ? ['required', 'string', 'min:8', 'max:255']
                : ['nullable', 'string', 'min:8', 'max:255'],
            'roleId' => ['required', 'integer', $this->existsRule('roles', 'id')],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return array_merge($this->baseValidationAttributes(), [
            'name' => 'member name',
            'email' => 'email address',
            'roleId' => 'role',
        ]);
    }

    #[On('open-member-modal')]
    public function openModal(): void
    {
        $this->authorize('create', CompanyMembership::class);

        $this->reset(['name', 'email', 'phone', 'password', 'roleId']);
        $this->status = 'active';
        $this->resetValidation();

        Flux::modal('member-modal')->show();
    }

    public function saveMember(CompanyMembershipService $membershipService): void
    {
        $this->authorize('create', CompanyMembership::class);

        $validated = $this->validate();

        $saved = $this->runTenantAction(function () use ($membershipService, $validated): void {
            $membership = $membershipService->addMember(
                $this->currentCompanyId(),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => $validated['password'],
                    'role_id' => (int) $validated['roleId'],
                    'status' => $validated['status'],
                ],
                $this->currentMembership(),
            );

            $this->dispatchRecordSaved('member', $membership->id);
            $this->dispatch(LivewireEvents::MEMBERSHIP_LISTING_REFRESH);
            $this->notifySuccess(
                __('Added :name to :company.', [
                    'name' => $membership->user->name,
                    'company' => $this->currentCompany()->name,
                ]),
            );
        });

        if (! $saved) {
            return;
        }

        $this->reset(['name', 'email', 'phone', 'password', 'roleId']);
        $this->status = 'active';

        Flux::modal('member-modal')->close();
    }

    public function render(RoleRepository $roleRepository): View
    {
        $isOwner = $this->currentRole()?->companyRole() === CompanyRole::Owner;

        /** @var Collection<int, Role> $assignableRoles */
        $assignableRoles = $roleRepository->allOrdered()->reject(
            static fn (Role $role): bool => ! $isOwner && $role->companyRole() === CompanyRole::Owner,
        )->values();

        return view('livewire.memberships.form-modal', [
            'roles' => $assignableRoles,
        ]);
    }
}
