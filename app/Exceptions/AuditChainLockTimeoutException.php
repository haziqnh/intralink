<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class AuditChainLockTimeoutException extends RuntimeException
{
    public function __construct(string $message = 'Unable to acquire audit hash-chain advisory lock within timeout.')
    {
        parent::__construct($message);
    }
}
