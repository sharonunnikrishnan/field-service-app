@props([
    'title',
    'description' => null,
    'backHref' => null,
    'backLabel' => null,
    'separator' => false,
    'badge' => null,
    'actions' => null,
])

<header data-test="page-header" {{ $attributes->class('space-y-4') }}>
    @if (filled($backHref))
        <div>
            <flux:button
                variant="ghost"
                size="sm"
                icon="arrow-left"
                :href="$backHref"
                wire:navigate
                data-test="page-header-back"
            >
                {{ $backLabel ?? __('Back') }}
            </flux:button>
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl" level="1" class="tracking-tight">
                    {{ $title }}
                </flux:heading>

                @if ($badge)
                    <div data-test="page-header-badge">
                        {{ $badge }}
                    </div>
                @endif
            </div>

            @if (filled($description))
                <flux:text data-test="page-header-description">
                    {{ $description }}
                </flux:text>
            @endif
        </div>

        @if ($actions)
            <div data-test="page-header-actions" class="flex shrink-0 flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>

    @if ($separator)
        <flux:separator variant="subtle" />
    @endif
</header>
