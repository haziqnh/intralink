<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\EvaluationRubricResource\Pages;

use App\Filament\Admin\Resources\EvaluationRubricResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEvaluationRubrics extends ManageRecords
{
    protected static string $resource = EvaluationRubricResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
