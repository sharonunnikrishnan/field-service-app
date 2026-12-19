<x-modal.form
    name="member-modal"
    size="lg"
    submit="saveMember"
    :title="__('Add Team Member')"
    :description="__('Add an existing user by email or create a new member account for your company workspace.')"
    :submit-label="__('Add Member')"
    submit-target="saveMember"
    submit-test="save-member-button"
>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <flux:input
            wire:model="email"
            :label="__('Email Address')"
            type="email"
            required
            placeholder="alex@company.example"
            data-test="member-email-input"
        />

        <flux:input
            wire:model="name"
            :label="__('Full Name')"
            type="text"
            placeholder="Alex Rivera"
            data-test="member-name-input"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <flux:input
            wire:model="phone"
            :label="__('Phone')"
            type="text"
            placeholder="+91 98765 43210"
            data-test="member-phone-input"
        />

        <flux:input
            wire:model="password"
            :label="__('Temporary Password')"
            type="password"
            :description="__('Required only when creating a brand-new user account.')"
            data-test="member-password-input"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <flux:label>{{ __('Company Role') }}</flux:label>
            <select
                wire:model="roleId"
                data-test="member-role-select"
                @class([
                    'mt-1.5 w-full rounded-lg border bg-white px-3 py-2 text-sm text-zinc-900 dark:bg-zinc-800 dark:text-white',
                    'border-red-500 focus:border-red-500 dark:border-red-400' => $errors->has('roleId'),
                    'border-zinc-300 dark:border-zinc-600' => ! $errors->has('roleId'),
                ])
            >
                <option value="">{{ __('Select role...') }}</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <flux:error name="roleId" class="mt-1.5 text-xs" />
        </div>

        <div>
            <flux:label>{{ __('Membership Status') }}</flux:label>
            <select
                wire:model="status"
                data-test="member-status-select"
                @class([
                    'mt-1.5 w-full rounded-lg border bg-white px-3 py-2 text-sm text-zinc-900 dark:bg-zinc-800 dark:text-white',
                    'border-red-500 focus:border-red-500 dark:border-red-400' => $errors->has('status'),
                    'border-zinc-300 dark:border-zinc-600' => ! $errors->has('status'),
                ])
            >
                <option value="active">{{ __('Active') }}</option>
                <option value="inactive">{{ __('Inactive') }}</option>
            </select>
            <flux:error name="status" class="mt-1.5 text-xs" />
        </div>
    </div>
</x-modal.form>
