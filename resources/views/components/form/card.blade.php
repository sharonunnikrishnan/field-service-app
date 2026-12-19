@props([
    'submit' => null,
    'showValidationSummary' => true,
    'validationFields' => null,
    'card' => true,
])

@php
    $contentClasses = 'space-y-5';
@endphp

@if ($card)
    <div
        data-test="form-card"
        {{ $attributes->class('rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900') }}
    >
        @if (filled($submit))
            <form wire:submit="{{ $submit }}" class="{{ $contentClasses }}">
                @if ($showValidationSummary)
                    <x-validation-summary :fields="$validationFields" />
                @endif

                {{ $slot }}
            </form>
        @else
            <div class="{{ $contentClasses }}">
                @if ($showValidationSummary)
                    <x-validation-summary :fields="$validationFields" />
                @endif

                {{ $slot }}
            </div>
        @endif
    </div>
@else
    @if (filled($submit))
        <form wire:submit="{{ $submit }}" {{ $attributes->class($contentClasses) }}>
            @if ($showValidationSummary)
                <x-validation-summary :fields="$validationFields" />
            @endif

            {{ $slot }}
        </form>
    @else
        <div {{ $attributes->class($contentClasses) }}>
            @if ($showValidationSummary)
                <x-validation-summary :fields="$validationFields" />
            @endif

            {{ $slot }}
        </div>
    @endif
@endif
