<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

abstract class TenantNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $companyId;

    public function __construct(int $companyId)
    {
        if ($companyId <= 0) {
            throw new InvalidArgumentException('Tenant notifications require a valid positive company ID.');
        }

        $this->companyId = $companyId;

        // Defer queued delivery until the enclosing database transaction commits cleanly.
        $this->afterCommit();
    }

    /**
     * Keep notification delivery strictly on the mail channel under the 29-table DB freeze.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    protected function mailSubject(string $title, ?string $companyName = null): string
    {
        $prefix = trim((string) $companyName) !== ''
            ? trim((string) $companyName)
            : config('app.name', 'Facility Management');

        return "[{$prefix}] {$title}";
    }

    protected function workspaceActionUrl(string $routeName): string
    {
        return Route::has($routeName) ? route($routeName) : route('dashboard');
    }

    /**
     * Structured metadata attached to logs and queue failure context.
     *
     * @return array{company_id: int, notification: class-string<static>}
     */
    public function auditContext(): array
    {
        return [
            'company_id' => $this->companyId,
            'notification' => static::class,
        ];
    }
}
