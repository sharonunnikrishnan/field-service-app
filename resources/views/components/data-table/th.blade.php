@props([
    'align' => 'left',
    'sortable' => false,
    'field' => null,
    'sortField' => null,
    'sortDirection' => 'asc',
    'sortAction' => 'sortBy',
])

@php
    $alignClass = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };

    $justifyClass = match ($align) {
        'right' => 'justify-end',
        'center' => 'justify-center',
        default => 'justify-start',
    };

    $isSorted = $sortable && filled($field) && $sortField === $field;
    $ariaSort = match (true) {
        ! $sortable => null,
        $isSorted && $sortDirection === 'desc' => 'descending',
        $isSorted => 'ascending',
        default => 'none',
    };
@endphp

<th
    scope="col"
    @if ($ariaSort !== null) aria-sort="{{ $ariaSort }}" @endif
    {{ $attributes->class(['px-4 py-3', $alignClass]) }}
>
    @if ($sortable && filled($field))
        <button
            type="button"
            wire:click="{{ $sortAction }}('{{ $field }}')"
            data-test="sort-{{ $field }}"
            class="inline-flex w-full cursor-pointer items-center gap-1 uppercase tracking-wide transition hover:text-zinc-900 dark:hover:text-white {{ $justifyClass }}"
        >
            <span>{{ $slot }}</span>
            @if ($isSorted)
                <flux:icon
                    :name="$sortDirection === 'desc' ? 'chevron-down' : 'chevron-up'"
                    variant="micro"
                    class="size-3.5 text-zinc-900 dark:text-white"
                />
            @else
                <flux:icon
                    name="chevron-up-down"
                    variant="micro"
                    class="size-3.5 text-zinc-400 dark:text-zinc-500"
                />
            @endif
        </button>
    @else
        {{ $slot }}
    @endif
</th>
