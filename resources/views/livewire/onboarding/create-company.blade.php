<section class="mx-auto w-full max-w-2xl py-6">
    <x-page-header
        class="mb-6"
        :title="$hasActiveCompany ? __('Create Another Company') : __('Set Up Your Company Workspace')"
        :description="$hasActiveCompany
            ? __('Add a separate company workspace. You will become its Owner and can switch companies anytime.')
            : __('You do not belong to an active company yet. Create your company to start managing customers, properties, and work orders.')"
    />

    <x-form.card submit="createCompany">
        <x-form.section
            :title="__('Company Details')"
            :description="__('Primary identity and contact details for your company workspace.')"
        >
            <flux:input
                wire:model="name"
                :label="__('Company Name')"
                type="text"
                required
                autofocus
                placeholder="Acme Facility Services"
            />
        </x-form.section>

        <x-form.section cols="2">
            <flux:input
                wire:model="email"
                :label="__('Company Email')"
                type="email"
                placeholder="operations@acme.example"
            />

            <flux:input
                wire:model="phone"
                :label="__('Phone')"
                type="text"
                placeholder="+91 98765 43210"
            />
        </x-form.section>

        <x-form.section
            separator
            :title="__('Location')"
            :description="__('Headquarters or primary dispatch address.')"
        >
            <flux:textarea
                wire:model="address"
                :label="__('Street Address')"
                rows="2"
                placeholder="Building, street, or industrial park"
            />
        </x-form.section>

        <x-form.section cols="3">
            <flux:input wire:model="city" :label="__('City')" type="text" />
            <flux:input wire:model="state" :label="__('State')" type="text" />
            <flux:input wire:model="country" :label="__('Country')" type="text" required />
        </x-form.section>

        <x-form.actions
            :cancel-href="route('dashboard')"
            :submit-label="__('Create Company')"
            submit-target="createCompany"
            submit-test="create-company-submit"
        />
    </x-form.card>
</section>
