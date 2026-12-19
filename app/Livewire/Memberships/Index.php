<?php

namespace App\Livewire\Memberships;

use App\Concerns\DispatchesTenantEvents;
use App\Concerns\HandlesTenantExceptions;
use App\Concerns\InteractsWithCompanyContext;
use App\Concerns\NotifiesUsers;
use App\Concerns\ValidatesTenantForms;
use App\Livewire\LivewireEvents;
use App\Models\CompanyMembership;
use App\Repositories\CompanyMembershipRepository;
use App\Repositories\RoleRepository;
use App\Services\CompanyMembershipService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Team & Role Assignments')]
class Index extends Component
{
    use DispatchesTenantEvents;
    use HandlesTenantExceptions;
    use InteractsWithCompanyContext;
    use NotifiesUsers;
    use ValidatesTenantForms;
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $status = 'all';

    #[Url(as: 'role', history: true)]
    public string $roleFilter = '';

    #[Url(as: 'sort', history: true)]
    public string $sortField = 'id';

    #[Url(as: 'dir', history: true)]
    public string $sortDirection = 'asc';

    #[Url(as: 'per_page', history: true)]
    public int $perPage = 10;

    /** @var array<int, int|string> */
    public array $selectedRoles = [];

    #[Locked]
    public ?int $removeMembershipId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', CompanyMembership::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'roleFilter']);
        $this->status = 'all';
        $this->perPage = 10;
        $this->sortField = 'id';
        $this->sortDirection = 'asc';
        $this->resetPage();
    }

    #[On(LivewireEvents::MEMBERSHIP_LISTING_REFRESH)]
    public function refreshMembershipListing(): void {}

    public function assignRole(
        int $membershipId,
        CompanyMembershipService $membershipService,
        ?CompanyMembershipRepository $membershipRepository = null,
    ): void {
        $this->authorize('viewAny', CompanyMembership::class);

        $targetMembership = ($membershipRepository ?? app(CompanyMembershipRepository::class))->find($membershipId);

        if (! $targetMembership instanceof CompanyMembership) {
            abort(403, 'You are not authorized to modify this company membership.');
        }

        $this->authorize('assignRole', $targetMembership);

        $roleId = $this->selectedRoles[$membershipId] ?? null;

        $this->validate([
            "selectedRoles.{$membershipId}" => ['required', 'integer', $this->existsRule('roles', 'id')],
        ]);

        $this->runTenantAction(function () use ($membershipService, $membershipId, $roleId): void {
            $updated = $membershipService->assignRole(
                $this->currentCompanyId(),
                $membershipId,
                (int) $roleId,
                $this->currentMembership(),
            );

            $this->selectedRoles[$membershipId] = $updated->role_id;

            $this->notifySuccess(
                __('Updated role for :name to :role.', [
                    'name' => $updated->user->name,
                    'role' => $updated->role->name,
                ]),
            );
        });
    }

    public function toggleStatus(
        int $membershipId,
        CompanyMembershipService $membershipService,
        ?CompanyMembershipRepository $membershipRepository = null,
    ): void {
        $this->authorize('viewAny', CompanyMembership::class);

        $targetMembership = ($membershipRepository ?? app(CompanyMembershipRepository::class))->find($membershipId);

        if (! $targetMembership instanceof CompanyMembership) {
            abort(403, 'You are not authorized to modify this company membership.');
        }

        $this->authorize('update', $targetMembership);

        $nextStatus = $targetMembership->isActive() ? 'inactive' : 'active';

        $this->runTenantAction(function () use ($membershipService, $targetMembership, $nextStatus): void {
            $updated = $membershipService->updateStatus(
                $this->currentCompanyId(),
                $targetMembership->id,
                $nextStatus,
                $this->currentMembership(),
            );

            $this->notifySuccess(
                __(':name membership marked as :status.', [
                    'name' => $updated->user->name,
                    'status' => $updated->status,
                ]),
            );
        });
    }

    public function confirmRemove(
        int $membershipId,
        ?CompanyMembershipRepository $membershipRepository = null,
    ): void {
        $this->authorize('viewAny', CompanyMembership::class);

        $targetMembership = ($membershipRepository ?? app(CompanyMembershipRepository::class))->find($membershipId);

        if (! $targetMembership instanceof CompanyMembership) {
            abort(403, 'You are not authorized to remove this company membership.');
        }

        $this->authorize('delete', $targetMembership);

        $this->removeMembershipId = $targetMembership->id;

        Flux::modal('delete-member-modal')->show();
    }

    public function removeMember(
        CompanyMembershipService $membershipService,
        ?CompanyMembershipRepository $membershipRepository = null,
    ): void {
        $this->authorize('viewAny', CompanyMembership::class);

        if ($this->removeMembershipId === null) {
            return;
        }

        $targetMembership = ($membershipRepository ?? app(CompanyMembershipRepository::class))->find($this->removeMembershipId);

        if (! $targetMembership instanceof CompanyMembership) {
            abort(403, 'You are not authorized to remove this company membership.');
        }

        $this->authorize('delete', $targetMembership);

        $this->runTenantAction(function () use ($membershipService, $targetMembership): void {
            $membershipService->removeMember(
                $this->currentCompanyId(),
                $targetMembership->id,
                $this->currentMembership(),
            );

            $this->removeMembershipId = null;

            $this->dispatchRecordDeleted('member', $targetMembership->id);
            $this->notifySuccess(__('Team member removed from the company workspace.'));
        });

        Flux::modal('delete-member-modal')->close();
    }

    public function render(CompanyMembershipService $membershipService, RoleRepository $roleRepository): View
    {
        $this->authorize('viewAny', CompanyMembership::class);

        $companyId = $this->currentCompanyId();
        $roleIdFilter = is_numeric($this->roleFilter) && (int) $this->roleFilter > 0
            ? (int) $this->roleFilter
            : null;

        $memberships = $membershipService->paginateForCompany(
            $companyId,
            $this->search,
            $this->perPage,
            $this->status,
            $roleIdFilter,
            $this->sortField,
            $this->sortDirection,
        );

        foreach ($memberships->items() as $membership) {
            $this->selectedRoles[$membership->id] ??= $membership->role_id;
        }

        return view('livewire.memberships.index', [
            'memberships' => $memberships,
            'roles' => $roleRepository->allOrdered(),
            'statusCounts' => $membershipService->getStatusCounts($companyId),
        ]);
    }
}
