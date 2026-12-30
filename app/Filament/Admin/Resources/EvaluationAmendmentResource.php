<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Evaluations\DecideEvaluationAmendmentAction;
use App\Enums\AmendmentStatus;
use App\Filament\Admin\Resources\EvaluationAmendmentResource\Pages\ManageEvaluationAmendments;
use App\Models\EvaluationAmendmentRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EvaluationAmendmentResource extends Resource
{
    protected static ?string $model = EvaluationAmendmentRequest::class;

    protected static ?string $navigationLabel = 'Evaluation Amendments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::LockOpen;

    protected static ?int $navigationSort = 12;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('evaluation.placement.studentProfile.user.name')->label('Student'),
                TextColumn::make('evaluation.eval_type')->label('Eval')->badge(),
                TextColumn::make('requester.name')->label('Requested By [CSV]'),
                TextColumn::make('justification_reason')->limit(45)->wrap(),
                TextColumn::make('status')->badge()
                    ->color(fn (AmendmentStatus $state): string => match ($state) {
                        AmendmentStatus::Approved, AmendmentStatus::Completed => 'success',
                        AmendmentStatus::Pending => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('unlock_expires_at')->dateTime('d M Y, H:i')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve (24h Unlock)')
                    ->color('success')
                    ->visible(fn (EvaluationAmendmentRequest $record): bool => $record->status === AmendmentStatus::Pending)
                    ->schema([
                        Textarea::make('review_remark')->required()->minLength(5),
                    ])
                    ->action(function (EvaluationAmendmentRequest $record, array $data, DecideEvaluationAmendmentAction $decideAction): void {
                        $decideAction->execute($record, auth('web')->user(), AmendmentStatus::Approved, $data['review_remark']);
                        Notification::make()->title('Evaluation unlocked for 24-hour revision window')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (EvaluationAmendmentRequest $record): bool => $record->status === AmendmentStatus::Pending)
                    ->schema([
                        Textarea::make('review_remark')->required()->minLength(5),
                    ])
                    ->action(function (EvaluationAmendmentRequest $record, array $data, DecideEvaluationAmendmentAction $decideAction): void {
                        $decideAction->execute($record, auth('web')->user(), AmendmentStatus::Rejected, $data['review_remark']);
                        Notification::make()->title('Amendment request rejected')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEvaluationAmendments::route('/')];
    }
}
