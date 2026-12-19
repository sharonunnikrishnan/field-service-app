<x-error-page
    code="419"
    :page-title="__('Session Expired')"
    :label="__('Session Expired')"
    :heading="__('Page Session Expired')"
    :message="\App\Enums\TenantErrorCode::SessionExpired->defaultMessage()"
    tone="amber"
/>
