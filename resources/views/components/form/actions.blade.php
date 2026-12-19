@props([
    'submitLabel' => null,
    'submitTarget' => null,
    'submitTest' => null,
    'cancelLabel' => null,
    'cancelHref' => null,
    'cancelAction' => null,
    'modalClose' => false,
    'showSubmit' => true,
    'secondary' => null,
])

<div
    data-test="form-actions"
    {{ $attributes->class('flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between') }}
>
    <div class="flex flex-wrap items-center gap-2">
        @if ($secondary)
            {{ $secondary }}
        @endif
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2">
        @if ($modalClose)
            <flux:modal.close>
                <flux:button variant="ghost" data-test="form-cancel">
                    {{ $cancelLabel ?? __('Cancel') }}
                </flux:button>
            </flux:modal.close>
        @elseif (filled($cancelHref))
            <flux:button variant="ghost" :href="$cancelHref" wire:navigate data-test="form-cancel">
                {{ $cancelLabel ?? __('Cancel') }}
            </flux:button>
        @elseif (filled($cancelAction))
            <flux:button variant="ghost" type="button" wire:click="{{ $cancelAction }}" data-test="form-cancel">
                {{ $cancelLabel ?? __('Cancel') }}
            </flux:button>
        @endif

        @if ($showSubmit)
            <flux:button
                variant="primary"
                type="submit"
                wire:loading.attr="disabled"
                :wire:target="$submitTarget"
                :data-test="$submitTest ?? 'form-submit'"
            >
                {{ $submitLabel ?? __('Save Changes') }}
            </flux:button>
        @endif
    </div>
</div>
