<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        @if (app(\App\Services\CompanyContextService::class)->needsCompanyOnboarding())
            <x-alert
                variant="warning"
                :title="__('No Active Company Selected')"
                :message="__('Create a company workspace or wait for an administrator to activate your membership to access tenant features.')"
                data-test="no-company-onboarding-banner"
            >
                <x-slot:actions>
                    <flux:button
                        variant="primary"
                        :href="route('company.onboarding')"
                        wire:navigate
                        data-test="dashboard-create-company-button"
                    >
                        {{ __('Create Company') }}
                    </flux:button>
                </x-slot:actions>
            </x-alert>
        @endif

        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
            <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
            <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
            </div>
        </div>
        <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
        </div>
    </div>
</x-layouts::app>
