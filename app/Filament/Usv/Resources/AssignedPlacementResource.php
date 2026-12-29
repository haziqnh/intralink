<?php

declare(strict_types=1);

namespace App\Filament\Usv\Resources;

use App\Filament\Usv\Resources\AssignedPlacementResource\Pages\ManageAssignedPlacements;
use App\Models\Placement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
        return $table->columns([
            TextColumn::make('studentProfile.student_id_no')->label('Student ID')->searchable(),
            TextColumn::make('studentProfile.user.name')->label('Student')->searchable(),
            TextColumn::make('studentProfile.programme.code')->label('Prog')->badge(),
            TextColumn::make('company.name')->label('Company')->wrap(),
            TextColumn::make('csvContact.name')->label('Company Supervisor')->placeholder('Pending'),
            TextColumn::make('status')->badge(),
            TextColumn::make('final_mark')->label('Final Mark')->placeholder('Pending'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAssignedPlacements::route('/'),
        ];
    }
}
