<?php

declare(strict_types=1);

namespace App\Filament\Usv\Resources\AssignedPlacementResource\Pages;

use App\Filament\Usv\Resources\AssignedPlacementResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAssignedPlacements extends ManageRecords
{
    protected static string $resource = AssignedPlacementResource::class;
}
