<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Enums\AppealStatus;
use App\Enums\AppealType;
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
use Illuminate\Support\Facades\DB;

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
                    ->action(function (Appeal $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $autoOverride = false;
                            if ($record->appeal_type === AppealType::IneligibilityOverride) {
                                $record->studentProfile->forceFill([
                                    'eligibility_override' => true,
                                    'eligibility_override_remark' => 'Auto-applied via Appeal #'.$record->id.': '.$data['review_remark'],
                                    'eligibility_overridden_by' => auth('web')->id(),
                                    'eligibility_overridden_at' => now(),
                                ])->save();
                                $autoOverride = true;
                            }

                            $record->forceFill([
                                'status' => AppealStatus::Approved,
                                'auto_override_applied' => $autoOverride,
                                'reviewed_by' => auth('web')->id(),
                                'review_remark' => $data['review_remark'],
                                'reviewed_at' => now(),
                            ])->save();
                        });
                        Notification::make()->title('Appeal approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Appeal $record): bool => $record->status === AppealStatus::Pending)
                    ->schema([
                        Textarea::make('review_remark')->required()->minLength(5),
                    ])
                    ->action(function (Appeal $record, array $data): void {
                        $record->forceFill([
                            'status' => AppealStatus::Rejected,
                            'reviewed_by' => auth('web')->id(),
                            'review_remark' => $data['review_remark'],
                            'reviewed_at' => now(),
                        ])->save();
                        Notification::make()->title('Appeal rejected')->warning()->send();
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
