<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuditLogResource\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationLabel = 'Immutable Audit Logs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldCheck;

    protected static ?int $navigationSort = 9;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('seq_no', 'desc')
            ->columns([
                TextColumn::make('seq_no')->label('Seq #')->sortable(),
                TextColumn::make('event_type')->badge()->searchable(),
                TextColumn::make('actor_role')->badge()->color('info'),
                TextColumn::make('subject_type')->searchable(),
                TextColumn::make('subject_id')->label('Subject ID'),
                TextColumn::make('reason')->limit(40)->wrap()->placeholder('-'),
                TextColumn::make('hash')->label('SHA-256')->limit(14)->copyable()->fontFamily('mono'),
                TextColumn::make('created_at')->dateTime('d M Y, H:i:s')->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}
