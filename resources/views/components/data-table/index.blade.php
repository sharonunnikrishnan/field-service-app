@props([
    'paginator' => null,
    'toolbar' => null,
    'loadingTarget' => null,
    'loadingLabel' => null,
])

<div data-test="data-table-wrapper" {{ $attributes->class('space-y-4') }}>
    <div
        data-test="data-table"
        class="relative overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
    >
        @if (filled($loadingTarget))
            <x-loading-overlay :target="$loadingTarget" :label="$loadingLabel" />
        @endif

        @if ($toolbar)
            <div class="border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $toolbar }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                {{ $slot }}
            </table>
        </div>
    </div>

    @if ($paginator && $paginator->hasPages())
        <div data-test="data-table-pagination">
            {{ $paginator->links() }}
        </div>
    @endif
</div>
