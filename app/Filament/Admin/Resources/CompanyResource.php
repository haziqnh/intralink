<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Companies\VerifyCompanyAction;
use App\Enums\VerificationStatus;
use App\Enums\WorkMode;
use App\Filament\Admin\Resources\CompanyResource\Pages\ManageCompanies;
use App\Models\Company;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice2;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(180),
            TextInput::make('ssm_number')->required()->unique(ignoreRecord: true)->maxLength(40),
            TextInput::make('parent_company_name')->maxLength(180),
            TextInput::make('nature_of_business')->required()->maxLength(180),
            TextInput::make('address_line_1')->required()->maxLength(200),
            TextInput::make('address_line_2')->maxLength(200),
            TextInput::make('city')->required()->maxLength(100),
            TextInput::make('state')->required()->maxLength(60),
            TextInput::make('postcode')->required()->maxLength(10),
            TextInput::make('office_tel')->required()->maxLength(30),
            TextInput::make('fax')->maxLength(30),
            TextInput::make('email')->email()->required()->maxLength(191),
            TextInput::make('website')->url()->maxLength(255),
            Select::make('default_work_mode')
                ->options(collect(WorkMode::cases())->mapWithKeys(fn (WorkMode $m) => [$m->value => $m->name]))
                ->required(),
            Textarea::make('profile_summary')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('ssm_number')->label('SSM')->searchable(),
                TextColumn::make('state')->sortable(),
                TextColumn::make('city'),
                TextColumn::make('verification_status')->badge()
                    ->color(fn (VerificationStatus $state): string => match ($state) {
                        VerificationStatus::Verified => 'success',
                        VerificationStatus::Pending => 'warning',
                        VerificationStatus::Rejected => 'danger',
                    }),
                TextColumn::make('openings_count')->counts('openings')->label('Openings'),
                TextColumn::make('contacts_count')->counts('contacts')->label('Contacts'),
            ])
            ->filters([
                SelectFilter::make('verification_status')
                    ->options(collect(VerificationStatus::cases())->mapWithKeys(fn (VerificationStatus $s) => [$s->value => $s->value])),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon(Heroicon::CheckCircle)
                    ->visible(fn (Company $record): bool => $record->verification_status === VerificationStatus::Pending)
                    ->schema([
                        Textarea::make('remark')->label('Approval Note')->maxLength(500),
                    ])
                    ->action(function (Company $record, array $data, VerifyCompanyAction $verifyAction): void {
                        $verifyAction->execute($record, auth('web')->user(), VerificationStatus::Verified, $data['remark'] ?? 'Approved by Unit INTRA');
                        Notification::make()->title('Company verified')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::XCircle)
                    ->visible(fn (Company $record): bool => $record->verification_status === VerificationStatus::Pending)
                    ->schema([
                        Textarea::make('remark')->label('Rejection Reason')->required()->minLength(5),
                    ])
                    ->action(function (Company $record, array $data, VerifyCompanyAction $verifyAction): void {
                        $verifyAction->execute($record, auth('web')->user(), VerificationStatus::Rejected, $data['remark']);
                        Notification::make()->title('Company rejected')->warning()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanies::route('/'),
        ];
    }
}
