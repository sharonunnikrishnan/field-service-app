@props([
    'title' => null,
    'description' => null,
    'icon' => 'inbox',
    'compact' => false,
    'actions' => null,
])

<div
    data-test="empty-state"
    {{ $attributes->class([
        'mx-auto flex max-w-md flex-col items-center justify-center text-center',
        'py-4 px-3' => $compact,
        'py-12 px-4' => ! $compact,
    ]) }}
>
    @if (filled($icon))
        <div
            data-test="empty-state-icon"
            class="mb-3 flex size-11 items-center justify-center rounded-xl bg-zinc-100 text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500"
        >
            <flux:icon :name="$icon" class="size-6" />
        </div>
    @endif

    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">
        {{ $title ?? __('No records found.') }}
    </h3>

    @if (filled($description))
        <p data-test="empty-state-description" class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
            {{ $description }}
        </p>
    @endif

    @if ($actions || $slot->isNotEmpty())
        <div data-test="empty-state-actions" class="mt-4 flex flex-wrap items-center justify-center gap-2">
            {{ $actions ?? $slot }}
        </div>
    @endif
</div>
