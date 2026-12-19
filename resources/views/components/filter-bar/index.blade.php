@props([
    'searchModel' => 'search',
    'searchPlaceholder' => null,
    'searchValue' => '',
    'perPageModel' => 'perPage',
    'showPerPage' => true,
    'perPageOptions' => [10, 25, 50, 100],
    'paginator' => null,
    'hasActiveFilters' => false,
    'resetAction' => 'resetFilters',
    'loadingTarget' => null,
    'filters' => null,
    'chips' => null,
])

@php
    $searchActive = trim((string) $searchValue) !== '';
    $canReset = filled($resetAction) && ($hasActiveFilters || $searchActive);
    $hasChips = $chips && trim($chips) !== '';
    $resolvedLoadingTarget = $loadingTarget ?? collect([$searchModel, $perPageModel])->filter()->implode(', ');
    $showFeedbackBar = $paginator !== null || $canReset || $hasChips;
@endphp

<section
    data-test="filter-bar"
    {{ $attributes->class('space-y-3 rounded-xl border border-zinc-200 bg-white p-3.5 sm:p-4 dark:border-zinc-700 dark:bg-zinc-900') }}
>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="w-full lg:max-w-md">
            <flux:input
                wire:model.live.debounce.300ms="{{ $searchModel }}"
                icon="magnifying-glass"
                :placeholder="$searchPlaceholder ?? __('Search...')"
                clearable
                data-test="filter-search-input"
            />
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($filters)
                {{ $filters }}
            @endif

            @if ($showPerPage && filled($perPageModel))
                <div class="w-32">
                    <flux:select
                        wire:model.live="{{ $perPageModel }}"
                        :aria-label="__('Per Page')"
                        data-test="filter-per-page"
                    >
                        @foreach ($perPageOptions as $option)
                            <flux:select.option value="{{ $option }}">
                                {{ __(':count / page', ['count' => $option]) }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            @if ($canReset)
                <flux:button
                    variant="ghost"
                    size="sm"
                    icon="arrow-path"
                    wire:click="{{ $resetAction }}"
                    data-test="filter-reset"
                >
                    {{ __('Reset') }}
                </flux:button>
            @endif
        </div>
    </div>

    @if ($showFeedbackBar)
        <div
            data-test="filter-feedback-bar"
            class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 pt-2.5 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400"
        >
            <div class="flex flex-wrap items-center gap-2">
                @if ($paginator)
                    <span data-test="filter-results-summary" class="font-medium text-zinc-700 dark:text-zinc-300">
                        {{ __('Showing :from–:to of :total results', [
                            'from' => $paginator->firstItem() ?? 0,
                            'to' => $paginator->lastItem() ?? 0,
                            'total' => $paginator->total(),
                        ]) }}
                    </span>
                @endif

                @if ($hasChips)
                    {{ $chips }}
                @endif

                @if (filled($resolvedLoadingTarget))
                    <x-loading-indicator :target="$resolvedLoadingTarget" />
                @endif
            </div>

            @if ($canReset)
                <button
                    type="button"
                    wire:click="{{ $resetAction }}"
                    data-test="filter-clear-all"
                    class="cursor-pointer font-medium text-zinc-700 underline-offset-2 hover:underline dark:text-zinc-300"
                >
                    {{ __('Clear filters') }}
                </button>
            @endif
        </div>
    @endif
</section>
