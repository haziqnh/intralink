<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Students\OverrideStudentEligibilityAction;
use App\Filament\Admin\Resources\StudentProfileResource\Pages\ManageStudentProfiles;
use App\Models\StudentProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;

class StudentProfileResource extends Resource
{
    protected static ?string $model = StudentProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_id_no')->label('Student ID')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Name')->searchable()->sortable(),
                TextColumn::make('programme.code')->label('Prog')->badge(),
                TextColumn::make('cgpa')->sortable(),
                TextColumn::make('masked_nric')->label('NRIC (Masked)'),
                IconColumn::make('briefing_attended')->boolean()->label('Briefing'),
                IconColumn::make('eligibility_override')->boolean()->label('Override'),
                TextColumn::make('eligibility_state')
                    ->label('Eligible')
                    ->getStateUsing(fn (StudentProfile $record): string => $record->isEligibleForApplication() ? 'ELIGIBLE' : 'BLOCKED')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ELIGIBLE' ? 'success' : 'danger'),
            ])
            ->recordActions([
                Action::make('override')
                    ->label('Eligibility Override')
                    ->icon(Heroicon::AdjustmentsHorizontal)
                    ->color('warning')
                    ->schema([
                        Toggle::make('eligibility_override')->label('Enable Manual Override')->default(fn (StudentProfile $record) => $record->eligibility_override),
                        Textarea::make('remark')->label('Mandatory Justification Remark (min 10 chars)')->required()->default(fn (StudentProfile $record) => $record->eligibility_override_remark),
                    ])
                    ->action(function (StudentProfile $record, array $data, OverrideStudentEligibilityAction $action): void {
                        try {
                            $action->execute($record, auth('web')->user(), (bool) $data['eligibility_override'], (string) $data['remark']);
                            Notification::make()->title('Eligibility override updated')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Invalid override')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudentProfiles::route('/'),
        ];
    }
}
