<?php

namespace App\Exceptions;

use App\Enums\TenantErrorCode;
use DomainException;
use Throwable;

class TenantDomainException extends DomainException
{
    public readonly string $errorCode;

    public function __construct(
        string $message,
        public readonly ?int $companyId = null,
        TenantErrorCode|string $errorCode = TenantErrorCode::DomainRuleViolation,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        $this->errorCode = $errorCode instanceof TenantErrorCode ? $errorCode->value : $errorCode;

        parent::__construct($message, $code, $previous);
    }

    public static function forCompany(
        int $companyId,
        string $message,
        TenantErrorCode|string $errorCode = TenantErrorCode::DomainRuleViolation,
        ?Throwable $previous = null,
    ): self {
        return new self(
            message: $message,
            companyId: $companyId > 0 ? $companyId : null,
            errorCode: $errorCode,
            previous: $previous,
        );
    }
}
