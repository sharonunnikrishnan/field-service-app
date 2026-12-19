@props([
    'code',
    'label',
    'heading',
    'message',
    'tone' => 'rose',
    'pageTitle' => null,
])

@php
    $toneClass = match ($tone) {
        'amber' => 'text-amber-600 dark:text-amber-400',
        'zinc' => 'text-zinc-600 dark:text-zinc-400',
        default => 'text-rose-600 dark:text-rose-400',
    };
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $pageTitle ?? $heading])
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="flex min-h-svh flex-col items-center justify-center p-6 md:p-10">
            <div
                data-test="error-page-{{ $code }}"
                class="w-full max-w-md rounded-xl border border-zinc-200 bg-white p-6 text-center shadow-xs dark:border-zinc-700 dark:bg-zinc-900"
            >
                <p class="text-xs font-semibold uppercase tracking-wider {{ $toneClass }}">
                    {{ $code }} · {{ $label }}
                </p>
                <h1 class="mt-2 text-xl font-semibold text-zinc-900 dark:text-white">
                    {{ $heading }}
                </h1>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ $message }}
                </p>

                <div class="mt-6 flex items-center justify-center gap-3">
                    @isset($actions)
                        {{ $actions }}
                    @else
                        @auth
                            <flux:button variant="primary" :href="\App\Exceptions\TenantExceptionHandler::safeDashboardRoute()" wire:navigate>
                                {{ __('Back to Dashboard') }}
                            </flux:button>
                        @else
                            <flux:button variant="primary" :href="\App\Exceptions\TenantExceptionHandler::safeHomeRoute()" wire:navigate>
                                {{ __('Go Home') }}
                            </flux:button>
                        @endauth
                    @endisset
                </div>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
