<?php

declare(strict_types=1);

namespace App\Filament\Supervisor\Resources\SuperviseeEvaluationResource\Pages;

use App\Filament\Supervisor\Resources\SuperviseeEvaluationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSuperviseeEvaluations extends ManageRecords
{
    protected static string $resource = SuperviseeEvaluationResource::class;
}
