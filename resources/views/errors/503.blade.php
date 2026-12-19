<x-error-page
    code="503"
    :page-title="__('Service Unavailable')"
    :label="__('Maintenance')"
    :heading="__('Service Temporarily Unavailable')"
    :message="\App\Enums\TenantErrorCode::ServiceUnavailable->defaultMessage()"
    tone="zinc"
/>
