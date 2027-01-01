<?php

declare(strict_types=1);

namespace App\Filament\Hr\Resources;

use App\Actions\Placements\SubmitChrReportDutyAction;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Hr\Resources\CompanyPlacementResource\Pages\ManageCompanyPlacements;
use App\Models\CompanyContact;
use App\Models\Placement;
use App\Services\ZeroTrust\ExternalSessionContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Throwable;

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
            ->with([
                'studentProfile.user',
                'studentProfile.programme',
                'csvContact',
                'reportDuty.assignedCsvContact',
                'reportDuty.proofDocument',
            ])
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
                TextColumn::make('supervisor_display')
                    ->label('Supervisor')
                    ->getStateUsing(function (Placement $record): string {
                        if ($record->csvContact) {
                            return $record->csvContact->name;
                        }

                        $assigned = $record->reportDuty?->assignedCsvContact;
                        if ($assigned) {
                            $suffix = $assigned->verification_status === VerificationStatus::Pending
                                ? ' (Pending INTRA)'
                                : '';

                            return $assigned->name.$suffix;
                        }

                        return 'Unassigned';
                    })
                    ->wrap(),
                TextColumn::make('report_duty_status')
                    ->label('Report Duty')
                    ->badge()
                    ->getStateUsing(fn (Placement $record): string => self::reportDutyStateLabel($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Complete' => 'success',
                        'Awaiting HR' => 'warning',
                        'Awaiting INTRA CSV', 'Awaiting Student' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('status')->badge()
                    ->color(fn (PlacementStatus $state): string => match ($state) {
                        PlacementStatus::IntraActive, PlacementStatus::Completed, PlacementStatus::Graded => 'success',
                        PlacementStatus::Terminated => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('start_date')->date('d M Y')->placeholder('-'),
                TextColumn::make('end_date')->date('d M Y')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('download_proof')
                    ->label('Proof PDF')
                    ->icon(Heroicon::DocumentArrowDown)
                    ->color('gray')
                    ->visible(fn (Placement $record): bool => $record->reportDuty?->proofDocument !== null)
                    ->url(fn (Placement $record): string => route('documents.download', $record->reportDuty->proofDocument), shouldOpenInNewTab: true),
                Action::make('submit_report_duty')
                    ->label(fn (Placement $record): string => $record->reportDuty?->chr_submitted_at ? 'Update Report Duty' : 'Submit Report Duty')
                    ->icon(Heroicon::ClipboardDocumentCheck)
                    ->color(fn (Placement $record): string => $record->reportDuty?->chr_submitted_at ? 'warning' : 'primary')
                    ->visible(fn (Placement $record): bool => in_array($record->status, [PlacementStatus::UsvAssigned, PlacementStatus::ReportDutyPartial], true))
                    ->modalHeading(fn (Placement $record): string => "Company HR Report Duty — {$record->studentProfile->user->name}")
                    ->modalDescription(fn (Placement $record): HtmlString => self::buildStudentSummaryHtml($record))
                    ->fillForm(function (Placement $record): array {
                        $duty = $record->reportDuty;

                        return [
                            'chr_main_office_confirmed' => $duty?->chr_main_office_confirmed ?? true,
                            'chr_site_address_different' => (bool) ($duty?->chr_site_address_different ?? false),
                            'chr_actual_location_address' => $duty?->chr_actual_location_address,
                            'chr_actual_city' => $duty?->chr_actual_city,
                            'chr_actual_state' => $duty?->chr_actual_state,
                            'chr_actual_postcode' => $duty?->chr_actual_postcode,
                            'chr_company_branch' => $duty?->chr_company_branch,
                            'csv_mode' => 'existing',
                            'chr_assigned_csv_contact_id' => $duty?->chr_assigned_csv_contact_id,
                        ];
                    })
                    ->schema([
                        Toggle::make('chr_main_office_confirmed')
                            ->label('Confirm Company Main Office / Registered Address')
                            ->default(true),
                        Toggle::make('chr_site_address_different')
                            ->label('Actual Practical Site Address Differs from Main Office')
                            ->live()
                            ->default(false),
                        TextInput::make('chr_actual_location_address')
                            ->label('Actual Site Address')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => (bool) $get('chr_site_address_different'))
                            ->required(fn (Get $get): bool => (bool) $get('chr_site_address_different')),
                        TextInput::make('chr_actual_city')
                            ->label('Actual Site City')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => (bool) $get('chr_site_address_different'))
                            ->required(fn (Get $get): bool => (bool) $get('chr_site_address_different')),
                        TextInput::make('chr_actual_state')
                            ->label('Actual Site State')
                            ->maxLength(60)
                            ->visible(fn (Get $get): bool => (bool) $get('chr_site_address_different'))
                            ->required(fn (Get $get): bool => (bool) $get('chr_site_address_different')),
                        TextInput::make('chr_actual_postcode')
                            ->label('Actual Site Postcode')
                            ->maxLength(10)
                            ->visible(fn (Get $get): bool => (bool) $get('chr_site_address_different'))
                            ->required(fn (Get $get): bool => (bool) $get('chr_site_address_different')),
                        TextInput::make('chr_company_branch')
                            ->label('Company Branch / Department')
                            ->maxLength(150)
                            ->required(),
                        Radio::make('csv_mode')
                            ->label('Company Supervisor [CSV] Assignment')
                            ->options([
                                'existing' => 'Select Existing Verified Company Supervisor [CSV]',
                                'new' => 'Propose New Company Supervisor [CSV] (requires Unit INTRA verification)',
                            ])
                            ->default('existing')
                            ->live()
                            ->required(),
                        Select::make('chr_assigned_csv_contact_id')
                            ->label('Company Supervisor [CSV]')
                            ->options(fn (Placement $record): array => self::csvContactOptions($record))
                            ->searchable()
                            ->visible(fn (Get $get): bool => $get('csv_mode') === 'existing')
                            ->required(fn (Get $get): bool => $get('csv_mode') === 'existing'),
                        TextInput::make('new_csv_name')
                            ->label('New Supervisor Full Name')
                            ->maxLength(150)
                            ->visible(fn (Get $get): bool => $get('csv_mode') === 'new')
                            ->required(fn (Get $get): bool => $get('csv_mode') === 'new'),
                        TextInput::make('new_csv_job_title')
                            ->label('Job Title / Position')
                            ->maxLength(120)
                            ->default('Company Supervisor')
                            ->visible(fn (Get $get): bool => $get('csv_mode') === 'new')
                            ->required(fn (Get $get): bool => $get('csv_mode') === 'new'),
                        TextInput::make('new_csv_phone')
                            ->label('Phone Number')
                            ->maxLength(30)
                            ->visible(fn (Get $get): bool => $get('csv_mode') === 'new')
                            ->required(fn (Get $get): bool => $get('csv_mode') === 'new'),
                        TextInput::make('new_csv_email')
                            ->label('Corporate Email Address')
                            ->email()
                            ->maxLength(191)
                            ->visible(fn (Get $get): bool => $get('csv_mode') === 'new')
                            ->required(fn (Get $get): bool => $get('csv_mode') === 'new'),
                    ])
                    ->action(function (
                        Placement $record,
                        array $data,
                        SubmitChrReportDutyAction $submitChrReportDuty,
                        ExternalSessionContext $sessionContext,
                    ): void {
                        $hrUser = auth('external')->user();
                        Gate::forUser($hrUser)->authorize('submitChrReportDuty', $record);

                        if ($record->company_id !== $sessionContext->companyId()) {
                            Notification::make()->title('Unauthorized company scope')->danger()->send();

                            return;
                        }

                        $existingCsv = null;
                        $newCsvData = null;

                        if (($data['csv_mode'] ?? 'existing') === 'existing') {
                            $existingCsv = CompanyContact::query()
                                ->where('company_id', $record->company_id)
                                ->findOrFail($data['chr_assigned_csv_contact_id']);
                        } else {
                            $newCsvData = [
                                'name' => $data['new_csv_name'],
                                'job_title' => $data['new_csv_job_title'] ?? 'Company Supervisor',
                                'phone' => $data['new_csv_phone'],
                                'email' => $data['new_csv_email'],
                            ];
                        }

                        try {
                            $updated = $submitChrReportDuty->execute(
                                placement: $record,
                                hrUser: $hrUser,
                                data: $data,
                                existingCsv: $existingCsv,
                                newCsvData: $newCsvData,
                            );
                            $updated->loadMissing('reportDuty.assignedCsvContact');

                            if ($updated->status === PlacementStatus::IntraActive) {
                                Notification::make()
                                    ->title('Report Duty complete — placement is now INTRA_ACTIVE')
                                    ->body('4-week rolling E-Logbook cycles and evaluations have been initialized, and a magic link has been dispatched to the verified [CSV].')
                                    ->success()
                                    ->send();
                            } elseif ($updated->reportDuty?->assignedCsvContact?->verification_status === VerificationStatus::Pending) {
                                Notification::make()
                                    ->title('Report Duty submitted — awaiting Unit INTRA verification')
                                    ->body('The proposed [CSV] is saved as PENDING. The placement will automatically activate once Unit INTRA verifies this contact and the student has submitted.')
                                    ->warning()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Company HR Report Duty submitted')
                                    ->body('Waiting for the student to complete their Report Duty submission to activate the placement.')
                                    ->success()
                                    ->send();
                            }
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Cannot submit Report Duty')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    private static function reportDutyStateLabel(Placement $record): string
    {
        if (in_array($record->status, [PlacementStatus::IntraActive, PlacementStatus::Completed, PlacementStatus::Graded], true)) {
            return 'Complete';
        }

        if ($record->status === PlacementStatus::Confirmed) {
            return 'Awaiting USV';
        }

        if ($record->status === PlacementStatus::Terminated) {
            return 'Terminated';
        }

        $duty = $record->reportDuty;
        $studentDone = $duty?->student_submitted_at !== null;
        $chrDone = $duty?->chr_submitted_at !== null;

        if ($studentDone && $chrDone) {
            return 'Awaiting INTRA CSV';
        }

        if ($studentDone) {
            return 'Awaiting HR';
        }

        if ($chrDone) {
            return 'Awaiting Student';
        }

        return 'Pending';
    }

    /**
     * @return array<int, string>
     */
    private static function csvContactOptions(Placement $record): array
    {
        $verified = CompanyContact::query()
            ->where('company_id', $record->company_id)
            ->where('is_active', true)
            ->where('verification_status', VerificationStatus::Verified->value)
            ->whereHas('user', fn ($q) => $q->role(UserRole::CompanySupervisor->value, 'external'))
            ->get()
            ->mapWithKeys(fn (CompanyContact $c): array => [
                $c->id => "{$c->name} ({$c->email})",
            ])
            ->all();

        $assigned = $record->reportDuty?->assignedCsvContact;
        if (
            $assigned
            && $assigned->company_id === $record->company_id
            && $assigned->verification_status === VerificationStatus::Pending
            && ! array_key_exists($assigned->id, $verified)
        ) {
            $verified[$assigned->id] = "{$assigned->name} ({$assigned->email}) — Pending INTRA Verification";
        }

        return $verified;
    }

    private static function buildStudentSummaryHtml(Placement $record): HtmlString
    {
        $duty = $record->reportDuty;

        if (! $duty || ! $duty->student_submitted_at) {
            return new HtmlString(
                'The student has not submitted their Report Duty section yet. You may submit the company HR section now; the placement will activate once both parties complete submission and the assigned [CSV] is verified.'
            );
        }

        $date = e($duty->student_report_duty_date?->format('d M Y') ?? '-');
        $address = e(implode(', ', array_filter([
            $duty->student_practical_address,
            $duty->student_postcode,
            $duty->student_city,
            $duty->student_state,
        ])));
        $contact = e((string) ($duty->student_contact_no ?? '-'));
        $proofNote = $duty->proofDocument
            ? 'Proof PDF uploaded: '.e($duty->proofDocument->original_filename).' (use the Proof PDF button to download).'
            : 'No proof PDF uploaded yet.';

        return new HtmlString(
            "Student Report Duty submitted on {$duty->student_submitted_at->format('d M Y, H:i')}.<br>"
            ."<strong>Report Duty Date:</strong> {$date} &bull; <strong>Contact:</strong> {$contact}<br>"
            ."<strong>Practical Address:</strong> {$address}<br>"
            .$proofNote
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyPlacements::route('/'),
        ];
    }
}
