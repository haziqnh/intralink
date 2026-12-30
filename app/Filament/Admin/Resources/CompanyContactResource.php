<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Companies\VerifyCompanyContactAction;
use App\Actions\ZeroTrust\RevokeExternalAccessAction;
use App\Enums\ContactCategory;
use App\Enums\ExternalTokenStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Admin\Resources\CompanyContactResource\Pages\ManageCompanyContacts;
use App\Models\CompanyContact;
use App\Models\ExternalAccessToken;
use App\Services\Audit\HashChainedAuditService;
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
use Filament\Tables\Filters\TernaryFilter;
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
                TextColumn::make('pic_role')->label('PIC Role')->badge(),
                TextColumn::make('source')->badge(),
                TextColumn::make('email')->searchable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
                IconColumn::make('requires_intra_review')->boolean()->label('Needs Review'),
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
                TernaryFilter::make('requires_intra_review')->label('Requires INTRA Review'),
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
                    ->action(function (CompanyContact $record, array $data, VerifyCompanyContactAction $verifyAction): void {
                        try {
                            $verifyAction->execute(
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
                    ->action(function (CompanyContact $record, array $data, VerifyCompanyContactAction $verifyAction): void {
                        $verifyAction->execute($record, auth('web')->user(), VerificationStatus::Rejected, $data['remark']);
                        Notification::make()->title('Contact rejected')->warning()->send();
                    }),
                Action::make('mark_reviewed')
                    ->label('Mark Reviewed')
                    ->color('success')
                    ->icon(Heroicon::CheckCircle)
                    ->visible(fn (CompanyContact $record): bool => $record->requires_intra_review && $record->verification_status === VerificationStatus::Verified)
                    ->action(function (CompanyContact $record, HashChainedAuditService $audit): void {
                        $admin = auth('web')->user();
                        $record->forceFill([
                            'requires_intra_review' => false,
                            'verified_by' => $admin->id,
                            'verified_at' => now(),
                            'verification_remark' => 'Reviewed and approved by Unit INTRA.',
                        ])->save();

                        $audit->record(
                            eventType: 'company_contact.intra_reviewed',
                            subjectType: 'CompanyContact',
                            subjectId: $record->id,
                            before: ['requires_intra_review' => true],
                            after: ['requires_intra_review' => false, 'verification_status' => 'VERIFIED'],
                            actor: $admin,
                        );

                        Notification::make()->title('PIC marked as reviewed')->success()->send();
                    }),
                Action::make('reject_and_revoke')
                    ->label('Reject & Revoke')
                    ->color('danger')
                    ->icon(Heroicon::NoSymbol)
                    ->visible(fn (CompanyContact $record): bool => $record->requires_intra_review && $record->verification_status === VerificationStatus::Verified)
                    ->schema([
                        Textarea::make('remark')->label('Rejection & Revocation Reason')->required()->minLength(5),
                    ])
                    ->action(function (CompanyContact $record, array $data, RevokeExternalAccessAction $revoke, HashChainedAuditService $audit): void {
                        $admin = auth('web')->user();
                        $tokens = ExternalAccessToken::query()
                            ->where('contact_id', $record->id)
                            ->where('status', '!=', ExternalTokenStatus::Revoked->value)
                            ->get();

                        $terminated = 0;
                        foreach ($tokens as $token) {
                            $terminated += $revoke->revokeToken($token, $admin, $data['remark']);
                        }

                        $record->forceFill([
                            'verification_status' => VerificationStatus::Rejected,
                            'is_active' => false,
                            'requires_intra_review' => false,
                            'verification_remark' => trim((string) $data['remark']),
                            'verified_by' => $admin->id,
                            'verified_at' => now(),
                        ])->save();

                        $audit->record(
                            eventType: 'company_contact.intra_reviewed',
                            subjectType: 'CompanyContact',
                            subjectId: $record->id,
                            before: ['verification_status' => 'VERIFIED', 'is_active' => true, 'requires_intra_review' => true],
                            after: ['verification_status' => 'REJECTED', 'is_active' => false, 'requires_intra_review' => false, 'terminated_sessions' => $terminated],
                            reason: trim((string) $data['remark']),
                            actor: $admin,
                        );

                        Notification::make()->title("PIC rejected & {$terminated} active session(s) revoked")->warning()->send();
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
