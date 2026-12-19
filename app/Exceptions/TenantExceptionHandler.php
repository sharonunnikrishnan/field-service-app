<?php

namespace App\Exceptions;

use App\Enums\TenantErrorCode;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class TenantExceptionHandler
{
    public static function configure(Exceptions $exceptions): void
    {
        $exceptions->dontReport([
            UnauthorizedCompanyAccessException::class,
            TenantDomainException::class,
            DomainException::class,
        ]);

        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (DomainException $exception, Request $request): JsonResponse|RedirectResponse|Response {
            return self::renderDomainFailure(
                $request,
                self::safeMessage($exception, TenantErrorCode::DomainRuleViolation->defaultMessage()),
                self::resolveErrorCode($exception),
                422,
            );
        });

        $exceptions->render(function (QueryException $exception, Request $request): JsonResponse|RedirectResponse|Response|null {
            if (! self::isForeignKeyConstraintViolation($exception)) {
                return null;
            }

            return self::renderDomainFailure(
                $request,
                TenantErrorCode::ForeignKeyConstraint->defaultMessage(),
                TenantErrorCode::ForeignKeyConstraint->value,
                TenantErrorCode::ForeignKeyConstraint->httpStatus(),
            );
        });
    }

    public static function safeMessage(Throwable $exception, ?string $fallback = null): string
    {
        if (self::isForeignKeyConstraintViolation($exception)) {
            return TenantErrorCode::ForeignKeyConstraint->defaultMessage();
        }

        if ($exception instanceof ModelNotFoundException) {
            return TenantErrorCode::RecordNotFound->defaultMessage();
        }

        if ($exception instanceof TokenMismatchException) {
            return TenantErrorCode::SessionExpired->defaultMessage();
        }

        if ($exception instanceof AuthorizationException) {
            $message = trim($exception->getMessage());

            return $message !== '' && $message !== 'This action is unauthorized.' && ! self::looksLikeInternalTrace($message)
                ? $message
                : TenantErrorCode::UnauthorizedAction->defaultMessage();
        }

        if ($exception instanceof DomainException || $exception instanceof HttpExceptionInterface) {
            $message = trim($exception->getMessage());

            if ($message !== '' && ! self::looksLikeInternalTrace($message)) {
                return $message;
            }
        }

        return $fallback ?? TenantErrorCode::GenericUnexpected->defaultMessage();
    }

    public static function resolveErrorCode(Throwable $exception): string
    {
        if ($exception instanceof TenantDomainException) {
            return $exception->errorCode;
        }

        if (self::isForeignKeyConstraintViolation($exception)) {
            return TenantErrorCode::ForeignKeyConstraint->value;
        }

        if ($exception instanceof ModelNotFoundException) {
            return TenantErrorCode::RecordNotFound->value;
        }

        if ($exception instanceof UnauthorizedCompanyAccessException) {
            return TenantErrorCode::UnauthorizedCompany->value;
        }

        if ($exception instanceof AuthorizationException) {
            return TenantErrorCode::UnauthorizedAction->value;
        }

        if ($exception instanceof TokenMismatchException) {
            return TenantErrorCode::SessionExpired->value;
        }

        if ($exception instanceof DomainException) {
            return TenantErrorCode::DomainRuleViolation->value;
        }

        return TenantErrorCode::GenericUnexpected->value;
    }

    public static function looksLikeInternalTrace(string $message): bool
    {
        $patterns = [
            'SQLSTATE[',
            'PDOException',
            'QueryException',
            'Illuminate\\Database\\',
            'Stack trace:',
            '/vendor/',
            '\\vendor\\',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public static function isForeignKeyConstraintViolation(Throwable $exception): bool
    {
        if (! $exception instanceof QueryException) {
            return false;
        }

        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = $exception->getMessage();

        // MySQL 1451/1452 & SQLSTATE 23000 (including SQLite constraint violation code 19)
        return $sqlState === '23000'
            || in_array($driverCode, [1451, 1452, 19], true)
            || str_contains($message, 'SQLSTATE[23000]')
            || str_contains($message, 'FOREIGN KEY constraint failed');
    }

    public static function safeDashboardRoute(): string
    {
        return Route::has('dashboard') ? route('dashboard') : self::safeHomeRoute();
    }

    public static function safeHomeRoute(): string
    {
        return Route::has('home') ? route('home') : url('/');
    }

    protected static function renderDomainFailure(
        Request $request,
        string $message,
        string $code,
        int $status,
    ): JsonResponse|RedirectResponse|Response {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'code' => $code,
            ], $status);
        }

        if (! $request->isMethod('GET')) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $message);
        }

        return response($message, $status);
    }
}
