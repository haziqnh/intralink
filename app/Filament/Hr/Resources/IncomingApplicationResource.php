<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources;

use App\Actions\Applications\RespondToApplicationAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\ApplicationStatus;
use App\Enums\OtpPurpose;
use App\Services\ZeroTrust\ExternalSessionContext;
use App\Filament\Hr\Resources\IncomingApplicationResource\Pages\ManageIncomingApplications;
use App\Models\Application;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class IncomingApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static ?string $navigationLabel = 'Incoming Applications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::InboxArrowDown;

    /**
     * Strict tenant isolation: [CHR] sees ONLY their active company's applications.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth('external')->user();
        $companyIds = $user
            ? $user->companyContacts()->where('is_active', true)->pluck('company_id')->all()
            : [];

        return parent::getEloquentQuery()->whereIn('company_id', $companyIds);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_no')->label('Ref No')->searchable(),
                TextColumn::make('studentProfile.user.name')->label('Student')->searchable(),
                TextColumn::make('studentProfile.programme.code')->label('Prog')->badge(),
                TextColumn::make('opening.title')->label('Opening')->placeholder('General Application')->wrap(),
                TextColumn::make('status')->badge()
                    ->color(fn (ApplicationStatus $state): string => match ($state) {
                        ApplicationStatus::Offered, ApplicationStatus::AcceptedByStudent => 'success',
                        ApplicationStatus::LockedOut, ApplicationStatus::RejectedByCompany => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('locked_notice')
                    ->label('Notice')
                    ->getStateUsing(fn (Application $record): string => $record->status === ApplicationStatus::LockedOut ? RespondToApplicationAction::LOCKED_OUT_MESSAGE : '')
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('offer')
                    ->label('Offer Placement')
                    ->color('success')
                    ->visible(fn (Application $record): bool => $record->status === ApplicationStatus::Submitted)
                    ->schema([
                        Toggle::make('hr_facilities_provided')->default(true),
                        Toggle::make('hr_accommodation_provided')->default(false),
                        TextInput::make('hr_allowance_amount')->label('Allowance (MYR)')->numeric()->required(),
                        Select::make('hr_allowance_frequency')->options(['DAILY' => 'Daily', 'WEEKLY' => 'Weekly', 'MONTHLY' => 'Monthly'])->default('MONTHLY')->required(),
                        Toggle::make('hr_report_same_address')->label('Report at Same Address')->default(true),
                        DateTimePicker::make('student_response_deadline')->required()->default(now()->addDays(7)),
                        Textarea::make('hr_remarks'),
                    ])
                    ->action(function (Application $record, array $data, RespondToApplicationAction $action, VerifyStepUpOtpAction $stepUp, ExternalSessionContext $context): void {
                        $session = $context->session();
                        if (! $session || ! $stepUp->hasValidStepUp($session, OtpPurpose::StepUpAcceptance)) {
                            Notification::make()
                                ->title('Step-Up OTP Required')
                                ->body('Complete a fresh 6-digit Step-Up OTP verification before submitting an Online Acceptance offer.')
                                ->warning()
                                ->persistent()
                                ->send();
                            redirect()->route('external.step-up.show', ['purpose' => OtpPurpose::StepUpAcceptance->value]);

                            return;
                        }

                        try {
                            $action->execute($record, auth('external')->user(), ApplicationStatus::Offered, $data);
                            $stepUp->consumeStepUp($session);
                            Notification::make()->title('Offer submitted & Step-Up OTP consumed')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Cannot respond')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageIncomingApplications::route('/'),
        ];
    }
}
