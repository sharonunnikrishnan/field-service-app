<x-error-page
    code="429"
    :page-title="__('Too Many Requests')"
    :label="__('Rate Limited')"
    :heading="__('Too Many Requests')"
    :message="\App\Enums\TenantErrorCode::TooManyRequests->defaultMessage()"
    tone="amber"
/>
