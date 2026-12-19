@props([
    'bag' => 'default',
    'heading' => __('Please review the highlighted fields before continuing.'),
    'fields' => null,
])

@php
    $errorBag = isset($errors) ? $errors->getBag($bag) : new \Illuminate\Support\MessageBag;

    if (is_array($fields) && $fields !== []) {
        $messages = collect($fields)
            ->flatMap(fn (string $field): array => $errorBag->get($field))
            ->unique()
            ->values();
    } else {
        $messages = collect($errorBag->all())->unique()->values();
    }
@endphp

@if ($messages->isNotEmpty())
    <flux:callout
        variant="danger"
        icon="exclamation-triangle"
        :heading="$heading"
        role="alert"
        aria-live="polite"
        data-test="validation-summary"
        {{ $attributes }}
    >
        <flux:callout.text>
            <ul class="list-disc space-y-1 ps-4 text-xs sm:text-sm">
                @foreach ($messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </flux:callout.text>
    </flux:callout>
@endif
