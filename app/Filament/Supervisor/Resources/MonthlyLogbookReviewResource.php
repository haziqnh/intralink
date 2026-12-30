<?php

declare(strict_types=1);

namespace App\Filament\Supervisor\Resources;

use App\Actions\Logbook\AcknowledgeMonthlySummaryAction;
use App\Enums\LogbookMonthStatus;
use App\Filament\Supervisor\Resources\MonthlyLogbookReviewResource\Pages\ManageMonthlyLogbookReviews;
use App\Models\LogbookMonth;
use App\Services\ZeroTrust\ExternalSessionContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class MonthlyLogbookReviewResource extends Resource
{
    protected static ?string $model = LogbookMonth::class;

    protected static ?string $navigationLabel = 'Monthly Logbook Reviews';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;

    public static function getEloquentQuery(): Builder
    {
        $contactId = app(ExternalSessionContext::class)->contactId();

        return parent::getEloquentQuery()
            ->whereHas('placement', fn (Builder $q) => $q->where('csv_contact_id', $contactId ?? 0));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placement.studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('month_number')->label('Month')->prefix('Month-'),
                TextColumn::make('title')->limit(40)->wrap()->placeholder('Not submitted yet'),
                TextColumn::make('entries_count')->counts('entries')->label('Daily Logs'),
                TextColumn::make('status')->badge()
                    ->color(fn (LogbookMonthStatus $state): string => match ($state) {
                        LogbookMonthStatus::AcknowledgedLocked => 'success',
                        LogbookMonthStatus::PendingReview => 'warning',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('acknowledge')
                    ->label('Acknowledge & Lock')
                    ->color('success')
                    ->icon(Heroicon::LockClosed)
                    ->visible(fn (LogbookMonth $record): bool => $record->status === LogbookMonthStatus::PendingReview)
                    ->schema([
                        Textarea::make('csv_remarks')->label('Company Supervisor Remarks')->required()->minLength(5),
                    ])
                    ->action(function (LogbookMonth $record, array $data, AcknowledgeMonthlySummaryAction $ackAction): void {
                        try {
                            $ackAction->execute($record, auth('external')->user(), $data['csv_remarks']);
                            Notification::make()->title('Monthly summary acknowledged — all daily entries permanently locked')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Error')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMonthlyLogbookReviews::route('/')];
    }
}
