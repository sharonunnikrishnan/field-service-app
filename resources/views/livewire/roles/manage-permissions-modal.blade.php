@php
    $modalTitle = $roleName !== ''
        ? __('Manage Permissions').' · '.$roleName
        : __('Manage Permissions');
@endphp

<x-modal.form
    name="role-permissions-modal"
    size="3xl"
    submit="savePermissions"
    :title="$modalTitle"
    :description="$isOwnerRole
        ? __('The Owner role retains full permissions and cannot be restricted.')
        : __('Select the permissions granted to this role across modules.')"
    :show-submit="! $isOwnerRole"
    :cancel-label="__('Close')"
    :submit-label="__('Save Permissions')"
    submit-target="savePermissions"
    submit-test="save-role-permissions-button"
>
    <div class="max-h-[60vh] space-y-4 overflow-y-auto pr-1">
        @forelse ($permissionGroups as $module => $permissions)
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="mb-3 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                    {{ $module }}
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label
                            wire:key="perm-{{ $permission->id }}"
                            class="flex cursor-pointer items-start gap-2.5 rounded-md p-1.5 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/60"
                        >
                            <input
                                type="checkbox"
                                value="{{ $permission->id }}"
                                wire:model="selectedPermissionIds"
                                @disabled($isOwnerRole)
                                class="mt-0.5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800"
                            />
                            <span class="leading-tight">
                                <span class="block font-medium text-zinc-900 dark:text-white">{{ $permission->name }}</span>
                                <span class="block font-mono text-[11px] text-zinc-500 dark:text-zinc-400">{{ $permission->slug }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @empty
            <flux:text>{{ __('No permissions have been seeded yet.') }}</flux:text>
        @endforelse
    </div>

    <flux:error name="selectedPermissionIds" />
</x-modal.form>
