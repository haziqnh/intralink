<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PolicyDocumentResource\Pages;

use App\Enums\PolicyDocumentStatus;
use App\Filament\Admin\Resources\PolicyDocumentResource;
use App\Jobs\EmbedPolicyDocumentJob;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;

class ManagePolicyDocuments extends ManageRecords
{
    protected static string $resource = PolicyDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $data['slug'] = Str::slug($data['title']).'-'.Str::random(4);
                    $data['uploaded_by'] = auth('web')->id();
                    $data['status'] = PolicyDocumentStatus::EmbeddingPending->value;

                    return $data;
                })
                ->after(function ($record): void {
                    EmbedPolicyDocumentJob::dispatch($record->id, true);
                }),
        ];
    }
}
