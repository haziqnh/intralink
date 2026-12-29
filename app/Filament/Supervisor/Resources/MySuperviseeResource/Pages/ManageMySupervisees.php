<?php

declare(strict_types=1);

namespace App\Filament\Supervisor\Resources\MySuperviseeResource\Pages;

use App\Filament\Supervisor\Resources\MySuperviseeResource;
use Filament\Resources\Pages\ManageRecords;

class ManageMySupervisees extends ManageRecords
{
    protected static string $resource = MySuperviseeResource::class;
}
