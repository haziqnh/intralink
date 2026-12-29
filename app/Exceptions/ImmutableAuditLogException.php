<?php

declare(strict_types=1);

namespace App\Exceptions;

use LogicException;

class ImmutableAuditLogException extends LogicException
{
    public function __construct(string $message = 'INTRALink Security Violation: audit_logs is strictly append-only.')
    {
        parent::__construct($message);
    }
}
