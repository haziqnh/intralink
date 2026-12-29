<?php

declare(strict_types=1);

namespace App\Filament\Supervisor\Resources;

use App\Filament\Supervisor\Resources\MySuperviseeResource\Pages\ManageMySupervisees;
use App\Models\Placement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MySuperviseeResource extends Resource
{
    protected static ?string $model = Placement::class;

    protected static ?string $navigationLabel = 'My Supervisees';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    /**
     * Strict tenant isolation: [CSV] sees ONLY placements assigned to their contact record.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth('external')->user();
        $contactIds = $user
            ? $user->companyContacts()->where('is_active', true)->pluck('id')->all()
            : [];

        return parent::getEloquentQuery()->whereIn('csv_contact_id', $contactIds);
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
            TextColumn::make('studentProfile.nric')->label('NRIC')->copyable(),
            TextColumn::make('studentProfile.programme.code')->label('Prog')->badge(),
            TextColumn::make('status')->badge(),
            TextColumn::make('start_date')->date('d M Y'),
            TextColumn::make('end_date')->date('d M Y'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMySupervisees::route('/'),
        ];
    }
}
