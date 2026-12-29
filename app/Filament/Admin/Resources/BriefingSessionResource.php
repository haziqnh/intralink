<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\BriefingSessionResource\Pages\ManageBriefingSessions;
use App\Models\BriefingSession;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BriefingSessionResource extends Resource
{
    protected static ?string $model = BriefingSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('semester_id')->relationship('semester', 'code')->required(),
            TextInput::make('event_name')->required()->maxLength(180),
            DateTimePicker::make('scheduled_at')->required(),
            DateTimePicker::make('end_at')->required(),
            TextInput::make('venue_or_link')->required()->maxLength(255),
            TextInput::make('coordinator_name')->required()->maxLength(150),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('semester.code')->badge(),
                TextColumn::make('event_name')->searchable()->wrap(),
                TextColumn::make('scheduled_at')->dateTime('d M Y, H:i'),
                TextColumn::make('venue_or_link')->limit(30),
                TextColumn::make('attendances_count')->counts('attendances')->label('Attended'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBriefingSessions::route('/'),
        ];
    }
}
