@props([
    'variant' => 'info',
    'title' => null,
    'message' => null,
    'icon' => null,
    'dismissible' => false,
    'actions' => null,
])

@php
    $config = match ($variant) {
        'success' => [
            'color' => 'green',
            'icon' => 'check-circle',
            'role' => 'status',
        ],
        'warning' => [
            'color' => 'amber',
            'icon' => 'exclamation-triangle',
            'role' => 'alert',
        ],
        'danger', 'error' => [
            'color' => 'red',
            'icon' => 'exclamation-triangle',
            'role' => 'alert',
        ],
        default => [
            'color' => 'blue',
            'icon' => 'information-circle',
            'role' => 'status',
        ],
    };

    $resolvedIcon = $icon ?? $config['icon'];
@endphp

<div
    @if ($dismissible) x-data="{ shown: true }" x-show="shown" @endif
    data-test="alert-banner"
    data-variant="{{ $variant }}"
    {{ $attributes }}
>
    <flux:callout
        :color="$config['color']"
        :icon="$resolvedIcon"
        :heading="$title"
        :role="$config['role']"
        :inline="$actions !== null"
    >
        @if (filled($message))
            <flux:callout.text>
                {{ $message }}
            </flux:callout.text>
        @elseif ($slot->isNotEmpty())
            <flux:callout.text>
                {{ $slot }}
            </flux:callout.text>
        @endif

        @if ($actions)
            <x-slot:actions>
                {{ $actions }}
            </x-slot:actions>
        @endif

        @if ($dismissible)
            <x-slot:controls>
                <flux:button
                    variant="ghost"
                    size="xs"
                    icon="x-mark"
                    :aria-label="__('Dismiss alert')"
                    x-on:click="shown = false"
                    data-test="alert-dismiss"
                />
            </x-slot:controls>
        @endif
    </flux:callout>
</div>
