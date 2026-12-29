<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources\IncomingApplicationResource\Pages;

use App\Filament\Hr\Resources\IncomingApplicationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageIncomingApplications extends ManageRecords
{
    protected static string $resource = IncomingApplicationResource::class;
}
