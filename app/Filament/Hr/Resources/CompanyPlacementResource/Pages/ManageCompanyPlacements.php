<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources\CompanyPlacementResource\Pages;

use App\Filament\Hr\Resources\CompanyPlacementResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCompanyPlacements extends ManageRecords
{
    protected static string $resource = CompanyPlacementResource::class;
}
