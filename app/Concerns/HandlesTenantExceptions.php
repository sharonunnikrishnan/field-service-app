<?php

namespace App\Concerns;

use App\Enums\TenantErrorCode;
use App\Exceptions\TenantExceptionHandler;
use App\Services\TenantLogService;
use Closure;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

trait HandlesTenantExceptions
{
    abstract protected function notifyError(string $message, ?string $heading = null): void;

    /**
     * Execute a Livewire UI/service callback while turning expected business or FK errors into safe toast feedback.
     *
     * @param  Closure(): mixed  $callback
     */
    protected function runTenantAction(
        Closure $callback,
        ?string $constraintMessage = null,
    ): bool {
        try {
            $callback();

            return true;
        } catch (DomainException $exception) {
            $this->notifyError(
                TenantExceptionHandler::safeMessage(
                    $exception,
                    TenantErrorCode::DomainRuleViolation->defaultMessage(),
                ),
            );

            return false;
        } catch (QueryException $exception) {
            if (TenantExceptionHandler::isForeignKeyConstraintViolation($exception)) {
                $this->notifyError(
                    $constraintMessage ?? TenantErrorCode::ForeignKeyConstraint->defaultMessage(),
                );

                return false;
            }

            throw $exception;
        }
    }

    /**
     * Log an unexpected throwable safely without leaking internal details and show a standardized toast.
     */
    protected function handleUnexpectedException(Throwable $exception, ?string $userMessage = null): void
    {
        $sanitized = app(TenantLogService::class)->sanitizeContext([
            'component' => static::class,
            'exception' => $exception,
        ]);

        Log::error('Unexpected error handled cleanly in tenant UI action.', $sanitized);

        $this->notifyError($userMessage ?? TenantErrorCode::GenericUnexpected->defaultMessage());
    }
}
