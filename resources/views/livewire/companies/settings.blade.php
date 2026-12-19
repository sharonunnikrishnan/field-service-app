<div class="mx-auto w-full max-w-3xl space-y-6">
    <x-page-header
        :title="__('Company Profile')"
        :description="__('Manage contact, address, and workspace identity details for :company.', ['company' => $company->name])"
        :back-href="route('dashboard')"
    >
        <x-slot:badge>
            <flux:badge size="sm" :color="$company->isActive() ? 'emerald' : 'zinc'">
                {{ ucfirst($company->status) }}
            </flux:badge>
        </x-slot:badge>
    </x-page-header>

    <x-form.card submit="save">
        <x-form.section
            :title="__('Workspace Identity')"
            :description="__('Displayed across quotes, invoices, service reports, and customer emails.')"
        >
            <flux:input
                wire:model="name"
                :label="__('Company Name')"
                type="text"
                required
                data-test="company-settings-name"
            />
        </x-form.section>

        <x-form.section cols="2">
            <flux:input
                wire:model="email"
                :label="__('Company Email')"
                type="email"
                data-test="company-settings-email"
            />

            <flux:input
                wire:model="phone"
                :label="__('Phone')"
                type="text"
                data-test="company-settings-phone"
            />
        </x-form.section>

        <x-form.section
            separator
            :title="__('Headquarters Address')"
            :description="__('Primary dispatch and billing location.')"
        >
            <flux:textarea
                wire:model="address"
                :label="__('Street Address')"
                rows="2"
                data-test="company-settings-address"
            />
        </x-form.section>

        <x-form.section cols="3">
            <flux:input wire:model="city" :label="__('City')" type="text" data-test="company-settings-city" />
            <flux:input wire:model="state" :label="__('State')" type="text" data-test="company-settings-state" />
            <flux:input wire:model="country" :label="__('Country')" type="text" required data-test="company-settings-country" />
        </x-form.section>

        <x-form.actions
            :cancel-href="route('dashboard')"
            :submit-label="__('Save Profile')"
            submit-target="save"
            submit-test="company-settings-submit"
        />
    </x-form.card>
</div>
