<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

class InsufficientLogbookEntriesException extends DomainException
{
    public function __construct(string $message = 'At least one saved daily logbook entry is required to generate a Monthly Summary.')
    {
        parent::__construct($message);
    }
}
