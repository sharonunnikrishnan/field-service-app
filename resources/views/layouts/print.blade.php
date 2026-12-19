@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-zinc-100 text-zinc-900 antialiased print:bg-white">
    <main data-test="print-layout-container" class="mx-auto w-full max-w-4xl p-6 sm:p-8 print:max-w-none print:p-0">
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-10 print:rounded-none print:border-0 print:p-0 print:shadow-none">
            {{ $slot }}
        </div>
    </main>

    @fluxScripts
</body>

</html>
