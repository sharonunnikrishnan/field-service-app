<x-error-page
    code="404"
    :page-title="__('Page Not Found')"
    :label="__('Not Found')"
    :heading="__('Record or Page Not Found')"
    :message="\App\Enums\TenantErrorCode::RecordNotFound->defaultMessage()"
    tone="amber"
/>
