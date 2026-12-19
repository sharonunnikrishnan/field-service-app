<?php

namespace App\Livewire\Roles;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\HandlesTenantExceptions;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Enums\CompanyRole;
use App\Livewire\LivewireEvents;
use App\Models\Role;
use App\Services\PermissionService;
use App\Services\RoleService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ManagePermissionsModal extends Component
{
    use DispatchesTenantEvents;
    use HandlesTenantExceptions;
    use InteractsWithCompanyContext;
    use NotifiesUsers;

    #[Locked]
    public ?int $roleId = null;

    public string $roleName = '';

    #[Locked]
    public bool $isOwnerRole = false;

    /** @var list<int> */
    public array $selectedPermissionIds = [];

    #[On(LivewireEvents::ROLE_PERMISSIONS_MODAL_OPEN)]
    public function openModal(int $roleId, ?RoleService $roleService = null): void
    {
        $this->authorize('viewAny', Role::class);

        $role = ($roleService ?? app(RoleService::class))
            ->findOrFail($roleId)
            ->load('permissions');

        $this->authorize('view', $role);

        $this->roleId = $role->id;
        $this->roleName = $role->name;
        $this->isOwnerRole = $role->companyRole() === CompanyRole::Owner;

        /** @var list<int> $assignedIds */
        $assignedIds = $role->permissions
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->selectedPermissionIds = $assignedIds;

        Flux::modal('role-permissions-modal')->show();
    }

    public function savePermissions(PermissionService $permissionService, ?RoleService $roleService = null): void
    {
        $this->authorize('viewAny', Role::class);

        if ($this->roleId === null) {
            return;
        }

        $role = ($roleService ?? app(RoleService::class))->findOrFail($this->roleId);
        $this->authorize('managePermissions', $role);

        $succeeded = $this->runTenantAction(function () use ($permissionService, $role): void {
            $permissionService->syncRolePermissions($role->id, $this->selectedPermissionIds);
        });

        if (! $succeeded) {
            return;
        }

        $this->dispatchRefreshListing(LivewireEvents::ROLE_LISTING_REFRESH);

        $this->notifySuccess(__('Role permissions updated successfully.'));
        Flux::modal('role-permissions-modal')->close();
    }

    public function render(PermissionService $permissionService): View
    {
        return view('livewire.roles.manage-permissions-modal', [
            'permissionGroups' => $permissionService->allGroupedByModule(),
        ]);
    }
}
