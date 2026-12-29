<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\BriefingSessionResource\Pages;

use App\Filament\Admin\Resources\BriefingSessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBriefingSessions extends ManageRecords
{
    protected static string $resource = BriefingSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                $data['created_by'] = auth('web')->id();

                return $data;
            }),
        ];
    }
}
