<div class="space-y-6">
    <x-page-header
        :title="__('Roles')"
        :description="__('Manage system and custom roles available for assigning workspace permissions.')"
    >
        <x-slot:actions>
            <flux:button
                variant="primary"
                icon="plus"
                wire:click="$dispatch('{{ \App\Livewire\LivewireEvents::ROLE_MODAL_OPEN }}')"
                data-test="create-role-button"
            >
                {{ __('Add Role') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <x-filter-bar
        :search-value="$search"
        :search-placeholder="__('Search roles by name or slug...')"
        :paginator="$roles"
        :has-active-filters="$perPage !== 10"
    >
        @if ($search !== '')
            <x-slot:chips>
                <x-filter-bar.chip
                    :label="__('Search: :term', ['term' => $search])"
                    clear-action="$set('search', '')"
                />
            </x-slot:chips>
        @endif
    </x-filter-bar>

    <x-data-table :paginator="$roles" loading-target="search, perPage, resetFilters, gotoPage, nextPage, previousPage">
        <x-data-table.head>
            <x-data-table.th>{{ __('Name') }}</x-data-table.th>
            <x-data-table.th>{{ __('Slug') }}</x-data-table.th>
            <x-data-table.th>{{ __('Type') }}</x-data-table.th>
            <x-data-table.th>{{ __('Permissions') }}</x-data-table.th>
            <x-data-table.th>{{ __('Members (This Company)') }}</x-data-table.th>
            <x-data-table.th align="right">{{ __('Actions') }}</x-data-table.th>
        </x-data-table.head>

        <x-data-table.body>
            @forelse ($roles as $role)
                <x-data-table.row wire:key="role-{{ $role->id }}">
                    <x-data-table.td class="font-medium text-zinc-900 dark:text-white">
                        {{ $role->name }}
                    </x-data-table.td>
                    <x-data-table.td muted mono>
                        {{ $role->slug }}
                    </x-data-table.td>
                    <x-data-table.td>
                        @if ($role->isSystemRole())
                            <flux:badge size="sm" color="zinc">{{ __('System MVP') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="sky">{{ __('Custom') }}</flux:badge>
                        @endif
                    </x-data-table.td>
                    <x-data-table.td class="text-zinc-700 dark:text-zinc-300">
                        {{ $role->permissions_count ?? 0 }}
                    </x-data-table.td>
                    <x-data-table.td class="text-zinc-700 dark:text-zinc-300">
                        {{ $role->company_memberships_count ?? 0 }}
                    </x-data-table.td>
                    <x-data-table.td align="right">
                        <div class="inline-flex items-center gap-2">
                            <flux:button
                                size="xs"
                                variant="ghost"
                                wire:click="$dispatch('{{ \App\Livewire\LivewireEvents::ROLE_PERMISSIONS_MODAL_OPEN }}', { roleId: {{ $role->id }} })"
                                data-test="permissions-role-{{ $role->id }}"
                            >
                                {{ __('Permissions') }}
                            </flux:button>

                            <flux:button
                                size="xs"
                                variant="ghost"
                                wire:click="$dispatch('{{ \App\Livewire\LivewireEvents::ROLE_MODAL_OPEN }}', { roleId: {{ $role->id }} })"
                                data-test="edit-role-{{ $role->id }}"
                            >
                                {{ __('Edit') }}
                            </flux:button>

                            @unless ($role->isSystemRole())
                                <flux:button
                                    size="xs"
                                    variant="danger"
                                    wire:click="confirmDelete({{ $role->id }})"
                                    data-test="delete-role-{{ $role->id }}"
                                >
                                    {{ __('Delete') }}
                                </flux:button>
                            @endunless
                        </div>
                    </x-data-table.td>
                </x-data-table.row>
            @empty
                <x-data-table.empty
                    colspan="6"
                    icon="shield-check"
                    :message="__('No roles found matching your criteria.')"
                    :description="$search !== '' ? __('Try clearing or adjusting your search query.') : null"
                >
                    @if ($search !== '')
                        <flux:button size="xs" variant="subtle" wire:click="resetFilters">
                            {{ __('Clear search') }}
                        </flux:button>
                    @endif
                </x-data-table.empty>
            @endforelse
        </x-data-table.body>
    </x-data-table>

    <livewire:roles.form-modal />
    <livewire:roles.manage-permissions-modal />

    <x-modal.confirm
        name="delete-role-modal"
        :title="__('Delete Role')"
        :description="__('Are you sure you want to delete this custom role? Roles assigned to any company membership cannot be removed.')"
        confirm-action="deleteRole"
        :confirm-label="__('Delete Role')"
        confirm-test="confirm-delete-role"
    />
</div>
