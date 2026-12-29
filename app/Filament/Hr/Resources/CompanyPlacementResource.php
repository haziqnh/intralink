<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources;

use App\Enums\PlacementStatus;
use App\Filament\Hr\Resources\CompanyPlacementResource\Pages\ManageCompanyPlacements;
use App\Models\Placement;
use App\Services\ZeroTrust\ExternalSessionContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyPlacementResource extends Resource
{
    protected static ?string $model = Placement::class;

    protected static ?string $navigationLabel = 'Company Interns';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    protected static ?int $navigationSort = 2;

    /**
     * Strict tenant isolation: [CHR] sees ONLY interns placed at their active company.
     */
    public static function getEloquentQuery(): Builder
    {
        $companyId = app(ExternalSessionContext::class)->companyId();

        return parent::getEloquentQuery()
            ->where('company_id', $companyId ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('studentProfile.student_id_no')->label('Student ID')->searchable(),
                TextColumn::make('studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('studentProfile.nric')->label('NRIC')->copyable(),
                TextColumn::make('studentProfile.programme.code')->label('Prog')->badge(),
                TextColumn::make('csvContact.name')->label('Supervisor')->placeholder('Pending'),
                TextColumn::make('status')->badge()
                    ->color(fn (PlacementStatus $state): string => match ($state) {
                        PlacementStatus::IntraActive, PlacementStatus::Completed, PlacementStatus::Graded => 'success',
                        PlacementStatus::Terminated => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('start_date')->date('d M Y')->placeholder('-'),
                TextColumn::make('end_date')->date('d M Y')->placeholder('-'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyPlacements::route('/'),
        ];
    }
}
