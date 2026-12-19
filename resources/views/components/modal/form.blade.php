@props([
    'name',
    'title',
    'description' => null,
    'submit' => null,
    'size' => 'lg',
    'submitLabel' => null,
    'submitTarget' => null,
    'submitTest' => null,
    'cancelLabel' => null,
    'showSubmit' => true,
    'showValidationSummary' => true,
    'validationFields' => null,
    'footer' => null,
])

@php
    $sizeClass = match ($size) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        default => 'max-w-lg',
    };
@endphp

<flux:modal :name="$name" data-test="flux-form-modal" {{ $attributes->class($sizeClass) }}>
    <x-form.card
        :submit="$submit"
        :card="false"
        :show-validation-summary="$showValidationSummary"
        :validation-fields="$validationFields"
    >
        <div>
            <flux:heading size="lg">
                {{ $title }}
            </flux:heading>

            @if (filled($description))
                <flux:text class="mt-1">
                    {{ $description }}
                </flux:text>
            @endif
        </div>

        {{ $slot }}

        @if ($footer)
            {{ $footer }}
        @else
            <x-form.actions
                modal-close
                :show-submit="$showSubmit"
                :submit-label="$submitLabel ?? __('Save Changes')"
                :submit-target="$submitTarget ?? $submit"
                :submit-test="$submitTest"
                :cancel-label="$cancelLabel ?? __('Cancel')"
            />
        @endif
    </x-form.card>
</flux:modal>
