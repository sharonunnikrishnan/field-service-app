<?php

namespace App\Livewire\Roles;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\HandlesTenantExceptions;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Livewire\LivewireEvents;
use App\Models\Role;
use App\Services\RoleService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Roles Management')]
class Index extends Component
{
    use DispatchesTenantEvents;
    use HandlesTenantExceptions;
    use InteractsWithCompanyContext;
    use NotifiesUsers;
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'per_page', history: true)]
    public int $perPage = 10;

    #[Locked]
    public ?int $deleteRoleId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Role::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search']);
        $this->perPage = 10;
        $this->resetPage();
    }

    #[On(LivewireEvents::ROLE_LISTING_REFRESH)]
    public function refreshRoleListing(): void {}

    public function confirmDelete(int $roleId, ?RoleService $roleService = null): void
    {
        $this->authorize('viewAny', Role::class);

        $role = ($roleService ?? app(RoleService::class))->findOrFail($roleId);
        $this->authorize('delete', $role);

        $this->deleteRoleId = $role->id;

        Flux::modal('delete-role-modal')->show();
    }

    public function deleteRole(RoleService $roleService): void
    {
        $this->authorize('viewAny', Role::class);

        if ($this->deleteRoleId === null) {
            return;
        }

        $role = $roleService->findOrFail($this->deleteRoleId);
        $this->authorize('delete', $role);

        $this->runTenantAction(function () use ($roleService, $role): void {
            $roleService->delete($role->id);
            $this->deleteRoleId = null;

            $this->dispatchRecordDeleted('role', $role->id);
            $this->notifySuccess(__('Role deleted successfully.'));
        });

        Flux::modal('delete-role-modal')->close();
    }

    public function render(RoleService $roleService): View
    {
        $this->authorize('viewAny', Role::class);

        return view('livewire.roles.index', [
            'roles' => $roleService->paginate(
                $this->currentCompanyId(),
                $this->search,
                $this->perPage,
            ),
        ]);
    }
}
