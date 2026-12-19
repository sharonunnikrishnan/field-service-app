@props([
    'colspan' => 1,
    'message' => null,
    'title' => null,
    'description' => null,
    'icon' => 'inbox',
])

<tr data-test="data-table-empty">
    <td colspan="{{ $colspan }}" {{ $attributes->class('px-4 py-6 text-center text-zinc-500 dark:text-zinc-400') }}>
        <x-empty-state
            compact
            :icon="$icon"
            :title="$title ?? $message ?? __('No records found.')"
            :description="$description"
        >
            {{ $slot }}
        </x-empty-state>
    </td>
</tr>
