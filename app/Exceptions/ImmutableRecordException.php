<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

class ImmutableRecordException extends DomainException
{
    public function __construct(string $message = 'This record is locked and cannot be modified or deleted.')
    {
        parent::__construct($message);
    }
}
