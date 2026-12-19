@props([
    'name',
    'title',
    'description' => null,
    'confirmAction',
    'confirmLabel' => null,
    'cancelLabel' => null,
    'variant' => 'danger',
    'confirmTest' => null,
    'size' => 'md',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-lg',
        default => 'max-w-md',
    };

    $toneConfig = match ($variant) {
        'warning' => [
            'badge' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400',
            'icon' => 'exclamation-circle',
            'button' => 'primary',
            'defaultLabel' => __('Confirm'),
        ],
        'primary' => [
            'badge' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400',
            'icon' => 'check-circle',
            'button' => 'primary',
            'defaultLabel' => __('Confirm'),
        ],
        default => [
            'badge' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400',
            'icon' => 'exclamation-triangle',
            'button' => 'danger',
            'defaultLabel' => __('Delete'),
        ],
    };

    $actionTarget = \Illuminate\Support\Str::before($confirmAction, '(');
@endphp

<flux:modal :name="$name" data-test="confirm-dialog" {{ $attributes->class($sizeClass) }}>
    <div class="space-y-4">
        <div class="flex items-start gap-3">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $toneConfig['badge'] }}">
                <flux:icon :name="$toneConfig['icon']" class="size-5" />
            </div>

            <div class="min-w-0 space-y-1">
                <flux:heading size="lg">
                    {{ $title }}
                </flux:heading>

                @if (filled($description))
                    <flux:text>
                        {{ $description }}
                    </flux:text>
                @endif
            </div>
        </div>

        @if ($slot->isNotEmpty())
            <div data-test="confirm-dialog-details">
                {{ $slot }}
            </div>
        @endif

        <div class="flex justify-end gap-2 pt-2">
            <flux:modal.close>
                <flux:button variant="ghost" data-test="confirm-dialog-cancel">
                    {{ $cancelLabel ?? __('Cancel') }}
                </flux:button>
            </flux:modal.close>

            <flux:button
                :variant="$toneConfig['button']"
                type="button"
                wire:click="{{ $confirmAction }}"
                wire:loading.attr="disabled"
                :wire:target="$actionTarget"
                :data-test="$confirmTest ?? 'confirm-dialog-submit'"
            >
                {{ $confirmLabel ?? $toneConfig['defaultLabel'] }}
            </flux:button>
        </div>
    </div>
</flux:modal>
