<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class UnauthorizedCompanyAccessException extends AccessDeniedHttpException
{
    public function __construct(
        string $message = 'You do not have access to this company.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $previous);
    }
}
