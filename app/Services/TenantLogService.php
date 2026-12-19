<?php

namespace App\Services;

use App\Models\CompanyMembership;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Stringable;
use Throwable;
use UnitEnum;

class TenantLogService
{
    public const REQUEST_ID_HEADER = 'X-Request-Id';

    public const REQUEST_ID_ATTRIBUTE = '_tenant_log_request_id';

    /** @var list<string> */
    private const SENSITIVE_KEY_SEGMENTS = [
        'password',
        'secret',
        'token',
        'authorization',
        'cookie',
        'api_key',
        'private_key',
        'recovery_codes',
        'credit_card',
        'card_number',
        'cvv',
        'passphrase',
    ];

    /** @var list<string> */
    private const SHARED_CONTEXT_KEYS = [
        'request_id',
        'user_id',
        'company_id',
        'role',
        'ip',
        'route',
    ];

    /**
     * Attach sanitized request and tenant metadata to Laravel's shared log context.
     *
     * @return array<string, mixed>
     */
    public function shareTenantContext(?CompanyMembership $membership = null, ?Request $request = null): array
    {
        $context = [
            'request_id' => $this->resolveRequestId($request),
            'user_id' => $membership?->user_id,
            'company_id' => $membership?->company_id,
            'role' => $membership?->role?->slug,
        ];

        if ($request instanceof Request) {
            $context['ip'] = $request->ip();
            $context['route'] = $request->route()?->getName() ?? $request->path();
        }

        $sanitized = $this->sanitizeContext($context);

        Log::shareContext($sanitized);

        return $sanitized;
    }

    /**
     * Remove tenant and request-scoped metadata from Laravel's shared log context.
     */
    public function clearTenantContext(): void
    {
        Log::flushSharedContext();
        Log::withoutContext(self::SHARED_CONTEXT_KEYS);
    }

    /**
     * Log a structured security warning on the security channel (and default channel for unified monitoring).
     *
     * @param  array<string, mixed>  $context
     */
    public function securityWarning(string $message, array $context = [], bool $mirrorToDefault = true): void
    {
        $sanitized = $this->sanitizeContext($context);

        if ($mirrorToDefault && config('logging.default') !== 'security') {
            Log::warning($message, $sanitized);
        }

        $this->writeToChannel('security', 'warning', $message, $sanitized);
    }

    /**
     * Log a structured tenant business audit entry on the tenant channel (and default channel unless identical).
     *
     * @param  array<string, mixed>  $context
     */
    public function tenantAudit(string $message, array $context = [], bool $mirrorToDefault = true): void
    {
        $sanitized = $this->sanitizeContext($context);

        if ($mirrorToDefault && config('logging.default') !== 'tenant') {
            Log::info($message, $sanitized);
        }

        $this->writeToChannel('tenant', 'info', $message, $sanitized);
    }

    /**
     * Recursively redact sensitive keys and normalize complex values for safe log serialization.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function sanitizeContext(array $context): array
    {
        $sanitized = [];

        foreach ($context as $key => $value) {
            $stringKey = (string) $key;

            if ($this->isSensitiveKey($stringKey)) {
                $sanitized[$stringKey] = '[REDACTED]';

                continue;
            }

            $sanitized[$stringKey] = $this->normalizeValue($value);
        }

        return $sanitized;
    }

    public function resolveRequestId(?Request $request = null): string
    {
        if ($request instanceof Request) {
            $cached = $request->attributes->get(self::REQUEST_ID_ATTRIBUTE);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }

            $headerId = $request->headers->get(self::REQUEST_ID_HEADER);
            $requestId = is_string($headerId) && preg_match('/^[A-Za-z0-9._-]{8,64}$/', trim($headerId)) === 1
                ? trim($headerId)
                : Str::uuid()->toString();

            $request->attributes->set(self::REQUEST_ID_ATTRIBUTE, $requestId);

            return $requestId;
        }

        return Str::uuid()->toString();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function writeToChannel(string $channel, string $level, string $message, array $context): void
    {
        /** @var mixed $logger */
        $logger = Log::channel($channel);

        if (! $logger instanceof LoggerInterface) {
            return;
        }

        $logger->log($level, $message, $context);
    }

    protected function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace('-', '_', $key));

        foreach (self::SENSITIVE_KEY_SEGMENTS as $segment) {
            if (str_contains($normalized, $segment)) {
                return true;
            }
        }

        return false;
    }

    protected function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $nestedKey => $nestedValue) {
                $stringKey = (string) $nestedKey;
                $normalized[$nestedKey] = $this->isSensitiveKey($stringKey)
                    ? '[REDACTED]'
                    : $this->normalizeValue($nestedValue);
            }

            return $normalized;
        }

        if ($value instanceof Model) {
            return [
                'model' => $value::class,
                'id' => $value->getKey(),
            ];
        }

        if ($value instanceof Throwable) {
            return [
                'exception' => $value::class,
                'message' => $value->getMessage(),
                'code' => $value->getCode(),
            ];
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value instanceof Stringable) {
            return (string) $value;
        }

        if (is_object($value)) {
            return $value::class;
        }

        return $value;
    }
}
