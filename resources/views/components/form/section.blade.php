@props([
    'title' => null,
    'description' => null,
    'cols' => 1,
    'separator' => false,
])

@php
    $gridClass = match ((string) $cols) {
        '2' => 'grid gap-4 sm:grid-cols-2',
        '3' => 'grid gap-4 sm:grid-cols-3',
        default => 'grid grid-cols-1 gap-4',
    };
@endphp

<section data-test="form-section" {{ $attributes->class('space-y-4') }}>
    @if ($separator)
        <flux:separator variant="subtle" />
    @endif

    @if (filled($title) || filled($description))
        <div class="space-y-1">
            @if (filled($title))
                <flux:heading size="base" level="2">
                    {{ $title }}
                </flux:heading>
            @endif

            @if (filled($description))
                <flux:text class="text-xs sm:text-sm">
                    {{ $description }}
                </flux:text>
            @endif
        </div>
    @endif

    <div class="{{ $gridClass }}">
        {{ $slot }}
    </div>
</section>
