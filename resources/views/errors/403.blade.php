@php
    $message = isset($exception) && $exception->getMessage() !== '' && ! \App\Exceptions\TenantExceptionHandler::looksLikeInternalTrace($exception->getMessage())
        ? $exception->getMessage()
        : __('You do not have permission to access this company workspace.');
@endphp

<x-error-page
    code="403"
    :label="__('Unauthorized Access')"
    :heading="__('Company Access Restricted')"
    :message="$message"
    tone="rose"
/>
