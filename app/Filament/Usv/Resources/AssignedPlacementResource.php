<?php

declare(strict_types=1);

namespace App\Filament\Usv\Resources;

use App\Actions\Evaluations\RecalculateFinalMarkAction;
use App\Enums\DocumentCategory;
use App\Filament\Usv\Resources\AssignedPlacementResource\Pages\ManageAssignedPlacements;
use App\Models\Placement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class AssignedPlacementResource extends Resource
{
    protected static ?string $model = Placement::class;

    protected static ?string $navigationLabel = 'My Assigned Students';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;

    /**
     * Strict row-level isolation: [USV] sees ONLY assigned placements.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('usv_user_id', auth('web')->id());
    }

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
                TextColumn::make('studentProfile.programme.code')->label('Prog')->badge(),
                TextColumn::make('company.name')->label('Company')->wrap(),
                TextColumn::make('csvContact.name')->label('Company Supervisor')->placeholder('Pending'),
                TextColumn::make('status')->badge(),
                TextColumn::make('final_mark')->label('Final Mark')->placeholder('Pending'),
                TextColumn::make('final_grade')->label('Grade')->badge()->placeholder('-'),
            ])
            ->recordActions([
                Action::make('download_report')
                    ->label('Industrial Report')
                    ->icon(Heroicon::DocumentArrowDown)
                    ->visible(fn (Placement $record): bool => $record->documents()->where('category', DocumentCategory::IndustrialReport->value)->where('is_current', true)->exists())
                    ->url(function (Placement $record): ?string {
                        $doc = $record->documents()->where('category', DocumentCategory::IndustrialReport->value)->where('is_current', true)->latest('id')->first();

                        return $doc ? route('documents.download', $doc) : null;
                    }),
                Action::make('grade')
                    ->label('Grade Final Mark')
                    ->color('success')
                    ->icon(Heroicon::AcademicCap)
                    ->schema([
                        TextInput::make('usv_report_mark')->label('Industrial Report Mark (0–100)')->numeric()->minValue(0)->maxValue(100)->default(fn (Placement $r) => $r->usv_report_mark)->required(),
                        TextInput::make('usv_logbook_mark')->label('E-Logbook Review Mark (0–100)')->numeric()->minValue(0)->maxValue(100)->default(fn (Placement $r) => $r->usv_logbook_mark)->required(),
                        TextInput::make('usv_presentation_mark')->label('Presentation Mark (0–100)')->numeric()->minValue(0)->maxValue(100)->default(fn (Placement $r) => $r->usv_presentation_mark)->required(),
                        Textarea::make('usv_remarks')->label('USV Overall Remarks')->default(fn (Placement $r) => $r->usv_remarks),
                    ])
                    ->action(function (Placement $record, array $data, RecalculateFinalMarkAction $recalcAction): void {
                        try {
                            $record->forceFill([
                                'usv_report_mark' => $data['usv_report_mark'],
                                'usv_logbook_mark' => $data['usv_logbook_mark'],
                                'usv_presentation_mark' => $data['usv_presentation_mark'],
                                'usv_remarks' => $data['usv_remarks'],
                            ])->save();
                            $graded = $recalcAction->execute($record->refresh(), auth('web')->user(), markGraded: true);
                            Notification::make()->title("Final Grade Computed: {$graded->final_mark}% ({$graded->final_grade})")->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Grading failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAssignedPlacements::route('/'),
        ];
    }
}
