@props([
    'label',
    'clearAction' => null,
])

<span
    data-test="filter-chip"
    {{ $attributes->class('inline-flex items-center gap-1 rounded-full border border-zinc-200 bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200') }}
>
    <span>{{ $label }}</span>

    @if (filled($clearAction))
        <button
            type="button"
            wire:click="{{ $clearAction }}"
            aria-label="{{ __('Remove filter: :label', ['label' => $label]) }}"
            data-test="filter-chip-clear"
            class="cursor-pointer rounded-full text-zinc-400 transition hover:text-zinc-900 dark:hover:text-white"
        >
            <flux:icon name="x-mark" variant="micro" class="size-3.5" />
        </button>
    @endif
</span>
