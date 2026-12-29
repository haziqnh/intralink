<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\StudentProfileResource\Pages;

use App\Filament\Admin\Resources\StudentProfileResource;
use Filament\Resources\Pages\ManageRecords;

class ManageStudentProfiles extends ManageRecords
{
    protected static string $resource = StudentProfileResource::class;
}
