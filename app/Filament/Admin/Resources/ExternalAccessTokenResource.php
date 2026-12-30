<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\ZeroTrust\RevokeExternalAccessAction;
use App\Enums\ExternalTokenStatus;
use App\Filament\Admin\Resources\ExternalAccessTokenResource\Pages\ManageExternalAccessTokens;
use App\Models\ExternalAccessToken;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExternalAccessTokenResource extends Resource
{
    protected static ?string $model = ExternalAccessToken::class;

    protected static ?string $navigationLabel = 'External Magic Links';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Key;

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('company.name')->searchable()->wrap(),
                TextColumn::make('contact.name')->searchable(),
                TextColumn::make('contact.email')->label('Email'),
                TextColumn::make('role_scope')->badge(),
                TextColumn::make('action_scope'),
                TextColumn::make('status')->badge()
                    ->color(fn (ExternalTokenStatus $state): string => match ($state) {
                        ExternalTokenStatus::Consumed => 'success',
                        ExternalTokenStatus::Issued, ExternalTokenStatus::OtpPending => 'warning',
                        ExternalTokenStatus::Revoked, ExternalTokenStatus::Expired => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('expires_at')->dateTime('d M Y, H:i'),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->icon(Heroicon::NoSymbol)
                    ->visible(fn (ExternalAccessToken $record): bool => $record->status !== ExternalTokenStatus::Revoked)
                    ->schema([
                        Textarea::make('reason')->label('Revocation Reason')->required()->minLength(5),
                    ])
                    ->action(function (ExternalAccessToken $record, array $data, RevokeExternalAccessAction $revokeAction): void {
                        $terminated = $revokeAction->revokeToken($record, auth('web')->user(), $data['reason']);
                        Notification::make()
                            ->title("Token revoked ({$terminated} active session(s) terminated)")
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExternalAccessTokens::route('/'),
        ];
    }
}
