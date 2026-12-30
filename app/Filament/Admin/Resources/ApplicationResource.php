<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Placements\ConfirmPlacementAction;
use App\Enums\ApplicationStatus;
use App\Filament\Admin\Resources\ApplicationResource\Pages\ManageApplications;
use App\Models\Application;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static ?string $navigationLabel = 'Applications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::InboxStack;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('reference_no')->label('Ref No')->searchable()->sortable(),
                TextColumn::make('studentProfile.student_id_no')->label('Student ID')->searchable(),
                TextColumn::make('studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('studentProfile.nric')->label('NRIC')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company.name')->label('Company')->searchable()->wrap(),
                TextColumn::make('opening.title')->label('Opening')->placeholder('General Application')->wrap(),
                TextColumn::make('contact.name')->label('PIC'),
                TextColumn::make('status')->badge()
                    ->color(fn (ApplicationStatus $state): string => match ($state) {
                        ApplicationStatus::AcceptedByStudent => 'success',
                        ApplicationStatus::Offered => 'info',
                        ApplicationStatus::RejectedByCompany, ApplicationStatus::LockedOut, ApplicationStatus::DeclinedByStudent => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('hr_allowance_amount')->label('Allowance (MYR)')->placeholder('-'),
                TextColumn::make('placement.status')->label('Placement')->badge()->placeholder('Not Confirmed'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ApplicationStatus::cases())->mapWithKeys(fn (ApplicationStatus $s) => [$s->value => $s->value])),
            ])
            ->recordActions([
                Action::make('cover_letter')
                    ->label('Cover Letter')
                    ->icon(Heroicon::DocumentText)
                    ->color('gray')
                    ->url(fn (Application $record): string => route('applications.cover-letter', $record), shouldOpenInNewTab: true),
                Action::make('confirm_placement')
                    ->label('Confirm Placement')
                    ->icon(Heroicon::CheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Student Placement')
                    ->modalDescription(fn (Application $record): string => "Confirm {$record->studentProfile->user->name}'s accepted offer at {$record->company->name}? This increments opening quota and creates the placement record.")
                    ->visible(fn (Application $record): bool => $record->status === ApplicationStatus::AcceptedByStudent && ! $record->placement()->exists())
                    ->action(function (Application $record, ConfirmPlacementAction $confirmAction): void {
                        try {
                            $placement = $confirmAction->execute($record, auth('web')->user());
                            Notification::make()
                                ->title('Placement Confirmed')
                                ->body("Placement #{$placement->id} created for {$record->studentProfile->user->name} at {$record->company->name}. You can now assign a USV in Placements.")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Cannot confirm placement')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageApplications::route('/'),
        ];
    }
}
