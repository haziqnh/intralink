<?php

declare(strict_types=1);

namespace App\Enums;

enum ProficiencyLevel: string
{
    case Beginner = 'BEGINNER';
    case Intermediate = 'INTERMEDIATE';
    case Advanced = 'ADVANCED';

    public function weight(): float
    {
        return match ($this) {
            self::Beginner => 0.70,
            self::Intermediate => 0.85,
            self::Advanced => 1.00,
        };
    }
}
