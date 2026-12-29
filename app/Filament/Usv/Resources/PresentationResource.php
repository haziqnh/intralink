<?php

declare(strict_types=1);

namespace App\Filament\Usv\Resources;

use App\Enums\PresentationStatus;
use App\Filament\Usv\Resources\PresentationResource\Pages\ManagePresentations;
use App\Models\Placement;
use App\Models\Presentation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PresentationResource extends Resource
{
    protected static ?string $model = Presentation::class;

    protected static ?string $navigationLabel = 'Presentations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('usv_user_id', auth('web')->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('placement_id')
                ->label('Assigned Student Placement')
                ->options(fn () => Placement::query()
                    ->with('studentProfile.user')
                    ->where('usv_user_id', auth('web')->id())
                    ->get()
                    ->mapWithKeys(fn (Placement $p) => [$p->id => "{$p->studentProfile->student_id_no} — {$p->studentProfile->user->name}"]))
                ->required(),
            DateTimePicker::make('scheduled_at')->required(),
            TextInput::make('venue_or_link')->required()->maxLength(255),
            TextInput::make('panel_members')->maxLength(255),
            Select::make('status')
                ->options(collect(PresentationStatus::cases())->mapWithKeys(fn (PresentationStatus $s) => [$s->value => $s->value]))
                ->default(PresentationStatus::Scheduled->value)
                ->required(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placement.studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('scheduled_at')->dateTime('d M Y, H:i'),
                TextColumn::make('venue_or_link')->wrap(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePresentations::route('/')];
    }
}
