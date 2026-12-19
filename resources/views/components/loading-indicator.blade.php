@props([
    'target' => null,
    'label' => null,
])

<span
    wire:loading.flex
    @if (filled($target)) wire:target="{{ $target }}" @endif
    role="status"
    aria-live="polite"
    data-test="loading-indicator"
    {{ $attributes->class('inline-flex items-center gap-1.5 rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300') }}
>
    <flux:icon name="arrow-path" variant="micro" class="size-3.5 animate-spin text-zinc-500 dark:text-zinc-400" />
    <span>{{ $label ?? __('Updating...') }}</span>
</span>
