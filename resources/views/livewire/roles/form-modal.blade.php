<x-modal.form
    name="role-modal"
    size="lg"
    submit="saveRole"
    :title="$roleId ? __('Edit Role') : __('Create Role')"
    :description="$isSystemRole
        ? __('System role identifiers remain locked; you may update the display name.')
        : __('Define a role name and unique slug identifier.')"
    :submit-label="$roleId ? __('Save Changes') : __('Create Role')"
    submit-target="saveRole"
    submit-test="save-role-button"
>
    <flux:input
        wire:model="name"
        :label="__('Role Name')"
        type="text"
        required
        placeholder="Dispatcher"
    />

    <flux:input
        wire:model="slug"
        :label="__('Role Slug')"
        type="text"
        :disabled="$isSystemRole"
        placeholder="dispatcher"
    />
</x-modal.form>
