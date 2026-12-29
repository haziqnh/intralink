<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class MfaDriverNotConfiguredException extends RuntimeException
{
    public function __construct(string $message = 'Requested MFA channel is not enrolled or configured for this account.')
    {
        parent::__construct($message);
    }
}
