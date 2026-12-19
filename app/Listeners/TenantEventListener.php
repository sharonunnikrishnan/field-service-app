<?php

namespace App\Listeners;

use App\Events\TenantDomainEvent;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Notifications\TenantNotification;
use App\Services\TenantLogService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;

abstract class TenantEventListener
{
    /**
     * Record a structured tenant audit log entry for the handled domain event.
     *
     * @param  array<string, mixed>  $context
     */
    protected function logEvent(TenantDomainEvent $event, string $message, array $context = []): void
    {
        app(TenantLogService::class)->tenantAudit(
            $message,
            array_merge($event->auditContext(), $context),
        );
    }

    /**
     * Deliver a tenant notification only when the target user is active and holds an active membership in $companyId.
     */
    protected function notifyActiveCompanyUser(int $companyId, int $userId, TenantNotification $notification): bool
    {
        if ($companyId <= 0 || $userId <= 0) {
            return false;
        }

        $membership = CompanyMembership::query()
            ->with(['user', 'company'])
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereHas('user', static fn ($query) => $query->where('status', 'active'))
            ->whereHas('company', static fn ($query) => $query->where('status', 'active'))
            ->first();

        if (! $membership instanceof CompanyMembership || $membership->user === null) {
            return false;
        }

        $membership->user->notify($notification);

        return true;
    }

    /**
     * Deliver a tenant notification via Laravel's on-demand mail route when the customer email is valid.
     */
    protected function notifyCustomerEmail(?string $email, TenantNotification $notification): bool
    {
        $trimmed = trim((string) $email);

        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        Notification::route('mail', $trimmed)->notify($notification);

        return true;
    }

    protected function resolveCompanyName(?Company $company): string
    {
        return $company instanceof Company && trim($company->name) !== ''
            ? $company->name
            : 'Workspace';
    }

    protected function formatEventDate(mixed $value, bool $withTime = false): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $withTime ? $value->toDateTimeString() : $value->toDateString();
        }

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        return null;
    }
}
