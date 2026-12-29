<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Companies\VerifyCompanyContactAction;
use App\Enums\ContactCategory;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Admin\Resources\CompanyContactResource\Pages\ManageCompanyContacts;
use App\Models\CompanyContact;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class CompanyContactResource extends Resource
{
    protected static ?string $model = CompanyContact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('company_id')->relationship('company', 'name')->searchable()->required(),
            Select::make('category')
                ->options(collect(ContactCategory::cases())->mapWithKeys(fn (ContactCategory $c) => [$c->value => $c->value]))
                ->required(),
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('job_title')->required()->maxLength(120),
            TextInput::make('phone')->required()->maxLength(30),
            TextInput::make('fax')->maxLength(30),
            TextInput::make('email')->email()->required()->maxLength(191),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->searchable()->sortable()->wrap(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('category')->badge(),
                TextColumn::make('email')->searchable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
                TextColumn::make('verification_status')->badge()
                    ->color(fn (VerificationStatus $state): string => match ($state) {
                        VerificationStatus::Verified => 'success',
                        VerificationStatus::Pending => 'warning',
                        VerificationStatus::Rejected => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('verification_status')
                    ->options(collect(VerificationStatus::cases())->mapWithKeys(fn (VerificationStatus $s) => [$s->value => $s->value])),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('Verify & Activate')
                    ->color('success')
                    ->icon(Heroicon::ShieldCheck)
                    ->visible(fn (CompanyContact $record): bool => $record->verification_status === VerificationStatus::Pending)
                    ->schema([
                        Select::make('external_role')
                            ->label('External Role')
                            ->options([
                                UserRole::CompanyHr->value => 'Company HR [CHR]',
                                UserRole::CompanySupervisor->value => 'Company Supervisor [CSV]',
                            ])
                            ->default(fn (CompanyContact $record): string => $record->category === ContactCategory::Hr ? UserRole::CompanyHr->value : UserRole::CompanySupervisor->value)
                            ->required(),
                        Textarea::make('remark')->label('Verification Note')->maxLength(500),
                    ])
                    ->action(function (CompanyContact $record, array $data, VerifyCompanyContactAction $action): void {
                        try {
                            $action->execute(
                                $record,
                                auth('web')->user(),
                                VerificationStatus::Verified,
                                $data['remark'] ?? 'Verified by Unit INTRA',
                                UserRole::from($data['external_role'])
                            );
                            Notification::make()->title('Contact verified & external account provisioned')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Verification blocked')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::XCircle)
                    ->visible(fn (CompanyContact $record): bool => $record->verification_status === VerificationStatus::Pending)
                    ->schema([
                        Textarea::make('remark')->label('Rejection Reason')->required()->minLength(5),
                    ])
                    ->action(function (CompanyContact $record, array $data, VerifyCompanyContactAction $action): void {
                        $action->execute($record, auth('web')->user(), VerificationStatus::Rejected, $data['remark']);
                        Notification::make()->title('Contact rejected')->warning()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyContacts::route('/'),
        ];
    }
}
