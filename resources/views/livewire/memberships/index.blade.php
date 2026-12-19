<div class="space-y-6">
    <x-page-header
        :title="__('Team Role Assignments')"
        :description="__('Manage company memberships, statuses, and role assignments for :company.', ['company' => $this->currentCompany()->name])"
    >
        @can('create', \App\Models\CompanyMembership::class)
            <x-slot:actions>
                <flux:button
                    variant="primary"
                    icon="plus"
                    wire:click="$dispatch('open-member-modal')"
                    data-test="create-member-button"
                >
                    {{ __('Add Member') }}
                </flux:button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="flex flex-wrap items-center gap-2" data-test="member-status-tabs">
        <flux:button
            size="xs"
            :variant="$status === 'all' ? 'primary' : 'ghost'"
            wire:click="setStatus('all')"
            data-test="status-tab-all"
        >
            {{ __('All (:count)', ['count' => $statusCounts['all']]) }}
        </flux:button>

        <flux:button
            size="xs"
            :variant="$status === 'active' ? 'primary' : 'ghost'"
            wire:click="setStatus('active')"
            data-test="status-tab-active"
        >
            {{ __('Active (:count)', ['count' => $statusCounts['active']]) }}
        </flux:button>

        <flux:button
            size="xs"
            :variant="$status === 'inactive' ? 'primary' : 'ghost'"
            wire:click="setStatus('inactive')"
            data-test="status-tab-inactive"
        >
            {{ __('Inactive (:count)', ['count' => $statusCounts['inactive']]) }}
        </flux:button>
    </div>

    <x-filter-bar
        :search-value="$search"
        :search-placeholder="__('Search team members by name or email...')"
        :paginator="$memberships"
        :has-active-filters="$perPage !== 10 || $status !== 'all' || $roleFilter !== ''"
        loading-target="search, status, roleFilter, perPage, resetFilters"
    >
        <x-slot:filters>
            <div class="w-44">
                <select
                    wire:model.live="roleFilter"
                    aria-label="{{ __('Filter by Role') }}"
                    data-test="filter-role-select"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs text-zinc-900 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white"
                >
                    <option value="">{{ __('All Roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:filters>

        @if ($search !== '' || $status !== 'all' || $roleFilter !== '')
            <x-slot:chips>
                @if ($search !== '')
                    <x-filter-bar.chip
                        :label="__('Search: :term', ['term' => $search])"
                        clear-action="$set('search', '')"
                    />
                @endif

                @if ($status !== 'all')
                    <x-filter-bar.chip
                        :label="__('Status: :status', ['status' => ucfirst($status)])"
                        clear-action="setStatus('all')"
                    />
                @endif

                @if ($roleFilter !== '')
                    @php
                        $selectedFilterRole = $roles->firstWhere('id', (int) $roleFilter);
                    @endphp
                    <x-filter-bar.chip
                        :label="__('Role: :role', ['role' => $selectedFilterRole?->name ?? $roleFilter])"
                        clear-action="$set('roleFilter', '')"
                    />
                @endif
            </x-slot:chips>
        @endif
    </x-filter-bar>

    <x-data-table :paginator="$memberships" loading-target="search, status, roleFilter, perPage, sortBy, setStatus, resetFilters, gotoPage, nextPage, previousPage">
        <x-data-table.head>
            <x-data-table.th sortable field="name" :sort-field="$sortField" :sort-direction="$sortDirection">
                {{ __('Member') }}
            </x-data-table.th>
            <x-data-table.th>{{ __('Email') }}</x-data-table.th>
            <x-data-table.th sortable field="status" :sort-field="$sortField" :sort-direction="$sortDirection">
                {{ __('Status') }}
            </x-data-table.th>
            <x-data-table.th>{{ __('Current Role') }}</x-data-table.th>
            <x-data-table.th align="right">{{ __('Actions') }}</x-data-table.th>
        </x-data-table.head>

        <x-data-table.body>
            @forelse ($memberships as $membership)
                <x-data-table.row wire:key="membership-{{ $membership->id }}">
                    <x-data-table.td class="font-medium text-zinc-900 dark:text-white">
                        {{ $membership->user?->name ?? __('Unknown User') }}
                    </x-data-table.td>
                    <x-data-table.td muted>
                        {{ $membership->user?->email ?? '—' }}
                    </x-data-table.td>
                    <x-data-table.td>
                        <flux:badge size="sm" :color="$membership->isActive() ? 'emerald' : 'zinc'">
                            {{ ucfirst($membership->status) }}
                        </flux:badge>
                    </x-data-table.td>
                    <x-data-table.td>
                        <flux:badge size="sm" color="sky">
                            {{ $membership->role?->name ?? __('Unassigned') }}
                        </flux:badge>
                    </x-data-table.td>
                    <x-data-table.td align="right">
                        <div class="inline-flex flex-col items-end gap-1.5">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <select
                                    wire:model="selectedRoles.{{ $membership->id }}"
                                    aria-label="{{ __('Role for :name', ['name' => $membership->user?->name ?? 'member']) }}"
                                    data-test="select-role-{{ $membership->id }}"
                                    @class([
                                        'rounded-lg border bg-white px-2.5 py-1.5 text-xs text-zinc-900 dark:bg-zinc-800 dark:text-white',
                                        'border-red-500 focus:border-red-500 dark:border-red-400' => $errors->has('selectedRoles.'.$membership->id),
                                        'border-zinc-300 dark:border-zinc-600' => ! $errors->has('selectedRoles.'.$membership->id),
                                    ])
                                >
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>

                                <flux:button
                                    size="xs"
                                    variant="primary"
                                    wire:click="assignRole({{ $membership->id }})"
                                    data-test="assign-role-{{ $membership->id }}"
                                >
                                    {{ __('Update') }}
                                </flux:button>

                                @can('update', $membership)
                                    @if ($membership->user_id !== auth()->id())
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            wire:click="toggleStatus({{ $membership->id }})"
                                            data-test="toggle-member-status-{{ $membership->id }}"
                                        >
                                            {{ $membership->isActive() ? __('Deactivate') : __('Activate') }}
                                        </flux:button>
                                    @endif
                                @endcan

                                @can('delete', $membership)
                                    <flux:button
                                        size="xs"
                                        variant="danger"
                                        wire:click="confirmRemove({{ $membership->id }})"
                                        data-test="remove-member-{{ $membership->id }}"
                                    >
                                        {{ __('Remove') }}
                                    </flux:button>
                                @endcan
                            </div>

                            <flux:error :name="'selectedRoles.'.$membership->id" class="text-right text-xs" />
                        </div>
                    </x-data-table.td>
                </x-data-table.row>
            @empty
                <x-data-table.empty
                    colspan="5"
                    icon="users"
                    :message="$search !== '' ? __('No company members found matching your search.') : __('No company members found matching your filters.')"
                    :description="$search !== '' || $status !== 'all' || $roleFilter !== '' ? __('Try clearing or adjusting your search or filters.') : null"
                >
                    @if ($search !== '' && $status === 'all' && $roleFilter === '')
                        <flux:button size="xs" variant="subtle" wire:click="resetFilters">
                            {{ __('Clear search') }}
                        </flux:button>
                    @elseif ($status !== 'all' || $roleFilter !== '')
                        <flux:button size="xs" variant="subtle" wire:click="resetFilters">
                            {{ __('Clear filters') }}
                        </flux:button>
                    @endif
                </x-data-table.empty>
            @endforelse
        </x-data-table.body>
    </x-data-table>

    @can('create', \App\Models\CompanyMembership::class)
        <livewire:memberships.form-modal />
    @endcan

    <x-modal.confirm
        name="delete-member-modal"
        :title="__('Remove Team Member')"
        :description="__('Are you sure you want to remove this member from your company workspace? Their global account will remain intact.')"
        confirm-action="removeMember"
        :confirm-label="__('Remove Member')"
        confirm-test="confirm-remove-member-button"
    />
</div>
