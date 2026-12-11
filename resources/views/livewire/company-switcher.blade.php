<div>
    @if ($activeCompany)
        <div class="px-2 py-1" data-test="company-switcher">
            @if ($hasMultipleCompanies)
                <flux:dropdown position="bottom" align="start" class="w-full">
                    <flux:button variant="subtle" size="sm" class="w-full justify-between px-2.5 py-2 text-start"
                        icon:trailing="chevrons-up-down" data-test="company-switcher-trigger">
                        <span class="grid min-w-0 flex-1 leading-tight">
                            <span class="truncate text-xs font-semibold text-zinc-900 dark:text-white">
                                {{ $activeCompany->name }}
                            </span>
                            @if ($activeRole)
                                <span class="truncate text-[11px] font-normal text-zinc-500 dark:text-zinc-400">
                                    {{ $activeRole->name }}
                                </span>
                            @endif
                        </span>
                    </flux:button>

                    <flux:menu class="w-60">
                        <div class="px-2 py-1.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            {{ __('Switch Company') }}
                        </div>

                        <flux:menu.separator />

                        @foreach ($memberships as $membership)
                            @php
                                $company = $membership->company;
                                $isCurrent = $company && $company->id === $activeCompany->id;
                            @endphp

                            @if ($company)
                                <flux:menu.item as="button" type="button" :icon="$isCurrent ? 'check' : 'building-office-2'"
                                    wire:click="switchCompany({{ $company->id }})" data-test="switch-company-{{ $company->id }}">
                                    <span class="grid min-w-0 flex-1 text-start leading-tight">
                                        <span class="truncate font-medium">{{ $company->name }}</span>
                                        @if ($membership->role)
                                            <span class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                                {{ $membership->role->name }}
                                            </span>
                                        @endif
                                    </span>
                                </flux:menu.item>
                            @endif
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            @else
                <div class="rounded-lg border border-zinc-200 bg-white px-2.5 py-2 dark:border-zinc-700 dark:bg-zinc-800/70"
                    data-test="company-switcher-single">
                    <div class="truncate text-xs font-semibold text-zinc-900 dark:text-white">
                        {{ $activeCompany->name }}
                    </div>
                    @if ($activeRole)
                        <div class="truncate text-[11px] text-zinc-500 dark:text-zinc-400">
                            {{ $activeRole->name }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @else
        <div class="px-2 py-1" data-test="company-switcher-empty">
            <div
                class="rounded-lg border border-dashed border-amber-300 bg-amber-50/70 px-2.5 py-2 dark:border-amber-700/70 dark:bg-amber-950/30">
                <div class="text-xs font-semibold text-amber-900 dark:text-amber-200">
                    {{ __('No active company') }}
                </div>
                <flux:link :href="route('company.onboarding')" class="mt-1 inline-block text-[11px] font-medium"
                    wire:navigate data-test="sidebar-create-company-link">
                    {{ __('Set up company') }}
                </flux:link>
            </div>
        </div>
    @endif
</div>