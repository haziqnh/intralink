<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Appeals\DecideAppealAction;
use App\Enums\AppealStatus;
use App\Filament\Admin\Resources\AppealResource\Pages\ManageAppeals;
use App\Models\Appeal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppealResource extends Resource
{
    protected static ?string $model = Appeal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Scale;

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studentProfile.student_id_no')->label('Student ID')->searchable(),
                TextColumn::make('studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('appeal_type')->badge(),
                TextColumn::make('reason')->limit(45)->wrap(),
                TextColumn::make('status')->badge()
                    ->color(fn (AppealStatus $state): string => match ($state) {
                        AppealStatus::Approved => 'success',
                        AppealStatus::Pending => 'warning',
                        AppealStatus::Rejected => 'danger',
                    }),
                IconColumn::make('auto_override_applied')->boolean()->label('Auto Override'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->visible(fn (Appeal $record): bool => $record->status === AppealStatus::Pending)
                    ->schema([
                        Textarea::make('review_remark')->required()->minLength(5),
                    ])
                    ->action(function (Appeal $record, array $data, DecideAppealAction $decideAction): void {
                        $decideAction->execute($record, auth('web')->user(), AppealStatus::Approved, $data['review_remark']);
                        Notification::make()->title('Appeal approved & logged to immutable audit chain')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Appeal $record): bool => $record->status === AppealStatus::Pending)
                    ->schema([
                        Textarea::make('review_remark')->required()->minLength(5),
                    ])
                    ->action(function (Appeal $record, array $data, DecideAppealAction $decideAction): void {
                        $decideAction->execute($record, auth('web')->user(), AppealStatus::Rejected, $data['review_remark']);
                        Notification::make()->title('Appeal rejected & logged')->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAppeals::route('/'),
        ];
    }
}
