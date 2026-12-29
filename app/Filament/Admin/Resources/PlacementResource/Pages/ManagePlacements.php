<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlacementResource\Pages;

use App\Filament\Admin\Resources\PlacementResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePlacements extends ManageRecords
{
    protected static string $resource = PlacementResource::class;
}
