<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\SemesterResource\Pages;

use App\Filament\Admin\Resources\SemesterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSemesters extends ManageRecords
{
    protected static string $resource = SemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
