<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources;

use App\Actions\ZeroTrust\RevokeExternalAccessAction;
use App\Enums\ExternalTokenStatus;
use App\Enums\UserRole;
use App\Filament\Hr\Resources\CompanyCsvAccessResource\Pages\ManageCompanyCsvAccess;
use App\Models\ExternalAccessToken;
use App\Services\ZeroTrust\ExternalSessionContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class CompanyCsvAccessResource extends Resource
{
    protected static ?string $model = ExternalAccessToken::class;

    protected static ?string $navigationLabel = 'Supervisor Access Links';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Key;

    /**
     * Strict tenant isolation: [CHR] sees & revokes ONLY same-company [CSV] tokens.
     */
    public static function getEloquentQuery(): Builder
    {
        $companyId = app(ExternalSessionContext::class)->companyId();

        return parent::getEloquentQuery()
            ->where('company_id', $companyId ?? 0)
            ->where('role_scope', UserRole::CompanySupervisor->value);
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
                TextColumn::make('contact.name')->label('Supervisor')->searchable(),
                TextColumn::make('contact.email')->label('Email'),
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
                    ->label('Revoke [CSV] Link')
                    ->color('danger')
                    ->icon(Heroicon::NoSymbol)
                    ->visible(fn (ExternalAccessToken $record): bool => $record->status !== ExternalTokenStatus::Revoked)
                    ->schema([
                        Textarea::make('reason')->label('Revocation Reason')->required()->minLength(5),
                    ])
                    ->action(function (ExternalAccessToken $record, array $data, RevokeExternalAccessAction $revokeAction): void {
                        $user = auth('external')->user();
                        Gate::forUser($user)->authorize('revoke', $record);
                        $terminated = $revokeAction->revokeToken($record, $user, $data['reason']);
                        Notification::make()
                            ->title("Supervisor link revoked ({$terminated} active session(s) terminated)")
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyCsvAccess::route('/'),
        ];
    }
}
