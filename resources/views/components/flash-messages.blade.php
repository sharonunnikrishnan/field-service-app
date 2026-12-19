@php
    $flashMap = [
        'success' => ['variant' => 'success', 'title' => __('Success')],
        'error' => ['variant' => 'danger', 'title' => __('Error')],
        'danger' => ['variant' => 'danger', 'title' => __('Error')],
        'warning' => ['variant' => 'warning', 'title' => __('Warning')],
        'info' => ['variant' => 'info', 'title' => __('Notice')],
        'status' => ['variant' => 'success', 'title' => __('Status')],
    ];

    $activeFlashes = [];

    foreach ($flashMap as $key => $meta) {
        $value = session($key);

        if (is_string($value) && trim($value) !== '') {
            $activeFlashes[] = [
                'key' => $key,
                'variant' => $meta['variant'],
                'title' => $meta['title'],
                'message' => $value,
            ];
        }
    }
@endphp

@if ($activeFlashes !== [])
    <div data-test="flash-messages" class="space-y-3">
        @foreach ($activeFlashes as $flash)
            <x-alert
                :variant="$flash['variant']"
                :title="$flash['title']"
                :message="$flash['message']"
                dismissible
                :data-test="'flash-'.$flash['key']"
            />
        @endforeach
    </div>
@endif
