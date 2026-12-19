@props([
    'align' => 'left',
    'muted' => false,
    'mono' => false,
    'nowrap' => false,
])

@php
    $alignClass = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };
@endphp

<td
    {{ $attributes->class([
        'px-4 py-3',
        $alignClass,
        'text-zinc-600 dark:text-zinc-400' => $muted,
        'font-mono text-xs' => $mono,
        'whitespace-nowrap' => $nowrap,
    ]) }}
>
    {{ $slot }}
</td>
