<section class="mx-auto w-full max-w-2xl py-6">
    <div class="mb-6 space-y-1">
        <flux:heading size="xl" level="1">
            {{ $hasActiveCompany ? __('Create Another Company') : __('Set Up Your Company Workspace') }}
        </flux:heading>
        <flux:text>
            @if ($hasActiveCompany)
                {{ __('Add a separate company workspace. You will become its Owner and can switch companies anytime.') }}
            @else
                {{ __('You do not belong to an active company yet. Create your company to start managing customers, properties, and work orders.') }}
            @endif
        </flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="createCompany" class="space-y-5">
            <flux:input
                wire:model="name"
                :label="__('Company Name')"
                type="text"
                required
                autofocus
                placeholder="Acme Facility Services"
            />

            <div class="grid gap-4 sm:grid-cols-2">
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
            </div>

            <flux:textarea
                wire:model="address"
                :label="__('Street Address')"
                rows="2"
                placeholder="Building, street, or industrial park"
            />

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="city" :label="__('City')" type="text" />
                <flux:input wire:model="state" :label="__('State')" type="text" />
                <flux:input wire:model="country" :label="__('Country')" type="text" required />
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <flux:button variant="ghost" :href="route('dashboard')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" data-test="create-company-submit">
                    {{ __('Create Company') }}
                </flux:button>
            </div>
        </form>
    </div>
</section>
