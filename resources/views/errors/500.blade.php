<x-error-page
    code="500"
    :page-title="__('Server Error')"
    :label="__('Unexpected Error')"
    :heading="__('Something Went Wrong')"
    :message="\App\Enums\TenantErrorCode::GenericUnexpected->defaultMessage()"
    tone="rose"
/>
