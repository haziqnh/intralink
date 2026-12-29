<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

class InvalidStateTransitionException extends DomainException
{
    public function __construct(string $from, string $to, string $entity = 'record')
    {
        parent::__construct("Invalid state transition for {$entity}: {$from} -> {$to}.");
    }
}
