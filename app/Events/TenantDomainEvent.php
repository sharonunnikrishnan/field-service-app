<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

abstract class TenantDomainEvent
{
    use Dispatchable;
    use SerializesModels;

    public readonly int $companyId;

    public readonly ?int $actorUserId;

    public function __construct(int $companyId, ?int $actorUserId = null)
    {
        if ($companyId <= 0) {
            throw new InvalidArgumentException('Tenant domain events require a valid positive company ID.');
        }

        if ($actorUserId !== null && $actorUserId <= 0) {
            throw new InvalidArgumentException('Actor user ID must be a positive integer when provided.');
        }

        $this->companyId = $companyId;
        $this->actorUserId = $actorUserId;
    }

    /**
     * Dispatch the event only after the active database transaction commits.
     */
    public static function dispatchAfterCommit(mixed ...$arguments): void
    {
        DB::afterCommit(static function () use ($arguments): void {
            static::dispatch(...$arguments);
        });
    }

    /**
     * Structured metadata shared across listeners and application logs.
     *
     * @return array{company_id: int, actor_user_id: int|null, event: class-string<static>}
     */
    public function auditContext(): array
    {
        return [
            'company_id' => $this->companyId,
            'actor_user_id' => $this->actorUserId,
            'event' => static::class,
        ];
    }
}
