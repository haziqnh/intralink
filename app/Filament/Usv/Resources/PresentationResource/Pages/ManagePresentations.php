<?php

declare(strict_types=1);

namespace App\Filament\Usv\Resources\PresentationResource\Pages;

use App\Filament\Usv\Resources\PresentationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePresentations extends ManageRecords
{
    protected static string $resource = PresentationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                $data['usv_user_id'] = auth('web')->id();

                return $data;
            }),
        ];
    }
}
