<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case CompanyHr = 'company_hr';
    case CompanySupervisor = 'company_supervisor';
    case IntraAdmin = 'intra_admin';
    case UniversitySupervisor = 'university_supervisor';

    public function guardName(): string
    {
        return match ($this) {
            self::CompanyHr, self::CompanySupervisor => 'external',
            self::Student, self::IntraAdmin, self::UniversitySupervisor => 'web',
        };
    }

    public function isExternal(): bool
    {
        return $this->guardName() === 'external';
    }

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student [S]',
            self::CompanyHr => 'Company HR [CHR]',
            self::CompanySupervisor => 'Company Supervisor [CSV]',
            self::IntraAdmin => 'Unit INTRA [INTRA]',
            self::UniversitySupervisor => 'University Supervisor [USV]',
        };
    }
}
