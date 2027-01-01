<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SemesterResource\Pages\ManageSemesters;
use App\Models\Semester;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SemesterResource extends Resource
{
    protected static ?string $model = Semester::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Clock;

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(24),
            TextInput::make('name')->required()->maxLength(100),
            DatePicker::make('start_date')->required(),
            DatePicker::make('end_date')->required(),
            DateTimePicker::make('application_open_at')->required(),
            DateTimePicker::make('application_close_at')->required(),
            DateTimePicker::make('industrial_report_due_at')->required(),
            DateTimePicker::make('eval1_open_at')->required(),
            DateTimePicker::make('eval1_due_at')->required(),
            DateTimePicker::make('eval2_open_at')->required(),
            DateTimePicker::make('eval2_due_at')->required(),
            TextInput::make('max_active_applications')->numeric()->default(20)->required(),
            TextInput::make('min_cgpa')->numeric()->step('0.01')->default(2.50)->required(),
            TextInput::make('default_duration_weeks')->numeric()->default(18)->required(),
            Toggle::make('is_active')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->badge(),
                TextColumn::make('name')->wrap(),
                TextColumn::make('application_open_at')->dateTime('d M Y'),
                TextColumn::make('application_close_at')->dateTime('d M Y'),
                TextColumn::make('max_active_applications')->label('Max Apps'),
                TextColumn::make('min_cgpa')->label('Min CGPA'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSemesters::route('/'),
        ];
    }
}
