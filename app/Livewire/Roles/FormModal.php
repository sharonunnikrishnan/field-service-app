<?php

namespace App\Livewire\Roles;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Concerns\ValidatesTenantForms;
use App\Livewire\LivewireEvents;
use App\Models\Role;
use App\Services\RoleService;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FormModal extends Component
{
    use DispatchesTenantEvents;
    use InteractsWithCompanyContext;
    use NotifiesUsers;
    use ValidatesTenantForms;

    #[Locked]
    public ?int $roleId = null;

    public string $name = '';

    public string $slug = '';

    #[Locked]
    public bool $isSystemRole = false;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return $this->mergeModeRules(
            $this->roleId,
            shared: [
                'name' => $this->shortTextRules(max: 100),
            ],
            createOnly: [
                'slug' => [
                    ...$this->codeIdentifierRules(required: false, max: 100),
                    $this->uniqueRule('roles', 'slug'),
                ],
            ],
            updateOnly: [
                'slug' => [
                    ...$this->codeIdentifierRules(required: false, max: 100),
                    $this->uniqueRule('roles', 'slug', $this->roleId),
                ],
            ],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return array_merge($this->baseValidationAttributes(), [
            'name' => 'role name',
            'slug' => 'role slug',
        ]);
    }

    #[On(LivewireEvents::ROLE_MODAL_OPEN)]
    public function openModal(?int $roleId = null, ?RoleService $roleService = null): void
    {
        $updating = $this->beginFormValidation($roleId, ['roleId', 'name', 'slug', 'isSystemRole']);

        if ($updating && $roleId !== null) {
            $this->authorize('viewAny', Role::class);
            $role = ($roleService ?? app(RoleService::class))->findOrFail($roleId);
            $this->authorize('update', $role);

            $this->roleId = $role->id;
            $this->name = $role->name;
            $this->slug = $role->slug;
            $this->isSystemRole = $role->isSystemRole();
        } else {
            $this->authorize('create', Role::class);
        }

        Flux::modal('role-modal')->show();
    }

    public function saveRole(RoleService $roleService): void
    {
        if ($this->roleId !== null) {
            $this->authorize('viewAny', Role::class);
            $role = $roleService->findOrFail($this->roleId);
            $this->authorize('update', $role);
        } else {
            $this->authorize('create', Role::class);
        }

        if ($this->slug === '' && $this->name !== '') {
            $this->slug = Str::slug($this->name, '_');
        } elseif ($this->slug !== '') {
            $this->slug = Str::slug($this->slug, '_');
        }

        $validated = $this->validate();

        try {
            if ($this->roleId !== null) {
                $savedRole = $roleService->update($this->roleId, $validated);
                $message = __('Role updated successfully.');
            } else {
                $savedRole = $roleService->create($validated);
                $message = __('Role created successfully.');
            }
        } catch (DomainException $exception) {
            $this->addError('slug', $exception->getMessage());

            return;
        }

        $this->finishFormValidation(['roleId', 'name', 'slug', 'isSystemRole']);
        $this->dispatchRecordSaved('role', $savedRole->id);

        $this->notifySuccess($message);
        Flux::modal('role-modal')->close();
    }

    public function render(): View
    {
        return view('livewire.roles.form-modal');
    }
}
