<?php

namespace App\Enums;

enum TenantErrorCode: string
{
    case GenericUnexpected = 'unexpected_error';
    case DomainRuleViolation = 'domain_error';
    case UnauthorizedCompany = 'unauthorized_company';
    case UnauthorizedAction = 'unauthorized_action';
    case RecordNotFound = 'record_not_found';
    case ForeignKeyConstraint = 'foreign_key_constraint';
    case InvalidStateTransition = 'invalid_state_transition';
    case ValidationFailed = 'validation_failed';
    case SessionExpired = 'session_expired';
    case TooManyRequests = 'too_many_requests';
    case ServiceUnavailable = 'service_unavailable';
    case InsufficientStock = 'insufficient_stock';
    case PaymentExceedsBalance = 'payment_exceeds_balance';

    public function defaultMessage(): string
    {
        return match ($this) {
            self::GenericUnexpected => __('An unexpected error occurred while processing your request. Please try again.'),
            self::DomainRuleViolation => __('The requested action could not be completed due to a business rule constraint.'),
            self::UnauthorizedCompany => __('You do not have access to the requested company workspace.'),
            self::UnauthorizedAction => __('You do not have permission to perform this action.'),
            self::RecordNotFound => __('The requested record could not be found in your current workspace.'),
            self::ForeignKeyConstraint => __('This record cannot be modified or deleted because it is referenced by existing records.'),
            self::InvalidStateTransition => __('This action is not allowed for the current status of the record.'),
            self::ValidationFailed => __('Please review the highlighted fields before continuing.'),
            self::SessionExpired => __('Your session has expired. Please refresh the page and try again.'),
            self::TooManyRequests => __('Too many requests were received. Please wait a moment before trying again.'),
            self::ServiceUnavailable => __('The workspace is temporarily unavailable for maintenance. Please try again shortly.'),
            self::InsufficientStock => __('Available inventory stock is insufficient to complete this request.'),
            self::PaymentExceedsBalance => __('Payment amount cannot exceed the remaining outstanding balance.'),
        };
    }

    public function httpStatus(): int
    {
        return match ($this) {
            self::GenericUnexpected => 500,
            self::UnauthorizedCompany, self::UnauthorizedAction => 403,
            self::RecordNotFound => 404,
            self::SessionExpired => 419,
            self::TooManyRequests => 429,
            self::ServiceUnavailable => 503,
            self::DomainRuleViolation,
            self::ForeignKeyConstraint,
            self::InvalidStateTransition,
            self::ValidationFailed,
            self::InsufficientStock,
            self::PaymentExceedsBalance => 422,
        };
    }
}
