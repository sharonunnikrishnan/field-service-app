@props([
    'target' => null,
    'label' => null,
])

<div
    wire:loading.delay.flex
    @if (filled($target)) wire:target="{{ $target }}" @endif
    role="status"
    aria-live="polite"
    data-test="loading-overlay"
    {{ $attributes->class('absolute inset-0 z-20 items-center justify-center bg-white/60 backdrop-blur-[1px] dark:bg-zinc-900/60') }}
>
    <div class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
        <flux:icon name="arrow-path" variant="micro" class="size-4 animate-spin text-zinc-600 dark:text-zinc-300" />
        <span>{{ $label ?? __('Loading...') }}</span>
    </div>
</div>
