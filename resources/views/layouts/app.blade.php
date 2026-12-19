@props([
    'title' => null,
    'maxWidth' => '7xl',
    'padded' => true,
])

@php
    $containerWidthClass = match ($maxWidth) {
        '2xl' => 'max-w-2xl',
        '4xl' => 'max-w-4xl',
        '5xl' => 'max-w-5xl',
        '6xl' => 'max-w-6xl',
        'full' => 'max-w-full',
        default => 'max-w-7xl',
    };
@endphp

<x-layouts::app.sidebar :title="$title">
    <flux:main class="flex-1">
        <div
            data-test="app-main-container"
            @class([
                'mx-auto w-full space-y-6',
                $containerWidthClass,
                'py-2 sm:py-4' => $padded,
            ])
        >
            <x-flash-messages />

            {{ $slot }}
        </div>
    </flux:main>
</x-layouts::app.sidebar>
