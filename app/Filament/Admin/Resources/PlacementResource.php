<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Placements\AssignUsvAction;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Filament\Admin\Resources\PlacementResource\Pages\ManagePlacements;
use App\Models\Placement;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlacementResource extends Resource
{
    protected static ?string $model = Placement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static ?int $navigationSort = 5;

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
                TextColumn::make('studentProfile.nric')->label('NRIC')->copyable(),
                TextColumn::make('company.name')->label('Company')->wrap(),
                TextColumn::make('usv.name')->label('USV')->placeholder('Unassigned'),
                TextColumn::make('csvContact.name')->label('CSV')->placeholder('Pending'),
                TextColumn::make('status')->badge()
                    ->color(fn (PlacementStatus $state): string => match ($state) {
                        PlacementStatus::IntraActive, PlacementStatus::Completed, PlacementStatus::Graded => 'success',
                        PlacementStatus::Terminated => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('start_date')->date('d M Y')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('assign_usv')
                    ->label('Assign USV')
                    ->icon(Heroicon::UserPlus)
                    ->schema([
                        Select::make('usv_user_id')
                            ->label('University Supervisor')
                            ->options(fn () => User::role(UserRole::UniversitySupervisor->value, 'web')->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (Placement $record, array $data, AssignUsvAction $assignAction): void {
                        $usv = User::query()->findOrFail($data['usv_user_id']);
                        $assignAction->execute($record, $usv, auth('web')->user());
                        Notification::make()->title('USV assigned')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePlacements::route('/'),
        ];
    }
}
