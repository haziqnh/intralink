<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Actions\Students\EnrollStudentAction;
use App\Actions\Students\OverrideStudentEligibilityAction;
use App\Actions\Students\SendStudentPasswordSetupAction;
use App\Filament\Admin\Resources\StudentProfileResource\Pages\ManageStudentProfiles;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Throwable;

class StudentProfileResource extends Resource
{
    protected static ?string $model = StudentProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_id_no')->label('Student ID')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Name')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('programme.code')->label('Prog')->badge(),
                TextColumn::make('semester.code')->label('Semester')->badge()->color('gray'),
                TextColumn::make('cgpa')->sortable(),
                TextColumn::make('nric')->label('NRIC')->copyable(),
                IconColumn::make('briefing_attended')->boolean()->label('Briefing'),
                IconColumn::make('eligibility_override')->boolean()->label('Override'),
                TextColumn::make('eligibility_state')
                    ->label('Eligible')
                    ->getStateUsing(fn (StudentProfile $record): string => $record->isEligibleForApplication() ? 'ELIGIBLE' : 'BLOCKED')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ELIGIBLE' ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('programme_id')
                    ->label('Programme')
                    ->options(fn () => Programme::query()->orderBy('code')->pluck('name', 'id')),
                SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->options(fn () => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->pluck('code', 'id')),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon(Heroicon::PencilSquare)
                    ->color('gray')
                    ->fillForm(fn (StudentProfile $record): array => [
                        'name' => $record->user?->name,
                        'email' => $record->user?->email,
                        'student_id_no' => $record->student_id_no,
                        'programme_id' => $record->programme_id,
                        'semester_id' => $record->semester_id,
                        'nric' => $record->nric,
                        'cgpa' => $record->cgpa,
                        'phone' => $record->phone,
                    ])
                    ->schema([
                        TextInput::make('name')->label('Full Name')->required()->maxLength(150),
                        TextInput::make('email')->label('Student Email')->email()->required()->maxLength(191),
                        TextInput::make('student_id_no')->label('Student ID')->required()->maxLength(30),
                        Select::make('programme_id')
                            ->label('Programme')
                            ->options(fn () => Programme::query()->orderBy('code')->pluck('name', 'id'))
                            ->required(),
                        Select::make('semester_id')
                            ->label('Semester')
                            ->options(fn () => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->pluck('name', 'id'))
                            ->required(),
                        TextInput::make('nric')->label('NRIC (12 digits)')->required()->maxLength(20),
                        TextInput::make('cgpa')->label('CGPA')->numeric()->minValue(0)->maxValue(4)->step(0.01)->required(),
                        TextInput::make('phone')->label('Phone')->required()->maxLength(25),
                    ])
                    ->action(function (StudentProfile $record, array $data, HashChainedAuditService $audit): void {
                        try {
                            $admin = auth('web')->user();
                            $email = strtolower(trim($data['email']));
                            $studentIdNo = strtoupper(trim($data['student_id_no']));
                            $normalizedNric = EnrollStudentAction::normalizeNric((string) $data['nric']);
                            $formattedNric = substr($normalizedNric, 0, 6).'-'.substr($normalizedNric, 6, 2).'-'.substr($normalizedNric, 8, 4);
                            $blindIndex = EnrollStudentAction::blindIndex($normalizedNric);

                            if (User::withTrashed()->where('email', $email)->where('id', '!=', $record->user_id)->exists()) {
                                throw new \DomainException("Email {$email} is already used by another account.");
                            }
                            if (StudentProfile::query()->where('student_id_no', $studentIdNo)->where('id', '!=', $record->id)->exists()) {
                                throw new \DomainException("Student ID {$studentIdNo} already exists.");
                            }
                            if (StudentProfile::query()->where('nric_blind_index', $blindIndex)->where('id', '!=', $record->id)->exists()) {
                                throw new \DomainException('Another student already uses this NRIC.');
                            }

                            DB::transaction(function () use ($record, $data, $email, $studentIdNo, $formattedNric, $normalizedNric, $blindIndex, $audit, $admin): void {
                                $record->user->forceFill([
                                    'name' => trim($data['name']),
                                    'email' => $email,
                                ])->save();

                                $record->forceFill([
                                    'programme_id' => (int) $data['programme_id'],
                                    'semester_id' => (int) $data['semester_id'],
                                    'student_id_no' => $studentIdNo,
                                    'nric_encrypted' => $formattedNric,
                                    'nric_last4' => substr($normalizedNric, -4),
                                    'nric_blind_index' => $blindIndex,
                                    'cgpa' => (float) $data['cgpa'],
                                    'phone' => trim($data['phone']),
                                ])->save();

                                $audit->record(
                                    eventType: 'student.updated',
                                    subjectType: 'StudentProfile',
                                    subjectId: $record->id,
                                    after: [
                                        'student_id_no' => $studentIdNo,
                                        'email' => $email,
                                        'programme_id' => (int) $data['programme_id'],
                                        'semester_id' => (int) $data['semester_id'],
                                    ],
                                    actor: $admin,
                                );
                            });

                            Notification::make()->title('Student profile updated')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Update failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('resend_password_setup')
                    ->label('Send Password Link')
                    ->icon(Heroicon::Envelope)
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Send Set-Password Email')
                    ->modalDescription(fn (StudentProfile $record): string => "Send a fresh expiring password setup link to {$record->user?->email}?")
                    ->action(function (StudentProfile $record, SendStudentPasswordSetupAction $sendAction): void {
                        try {
                            $sendAction->execute($record, auth('web')->user());
                            Notification::make()
                                ->title('Password setup email sent')
                                ->body("Sent to {$record->user?->email}")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Failed to send email')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('override')
                    ->label('Eligibility Override')
                    ->icon(Heroicon::AdjustmentsHorizontal)
                    ->color('warning')
                    ->schema([
                        Toggle::make('eligibility_override')->label('Enable Manual Override')->default(fn (StudentProfile $record) => $record->eligibility_override),
                        Textarea::make('remark')->label('Mandatory Justification Remark (min 10 chars)')->required()->default(fn (StudentProfile $record) => $record->eligibility_override_remark),
                    ])
                    ->action(function (StudentProfile $record, array $data, OverrideStudentEligibilityAction $overrideAction): void {
                        try {
                            $overrideAction->execute($record, auth('web')->user(), (bool) $data['eligibility_override'], (string) $data['remark']);
                            Notification::make()->title('Eligibility override updated')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Invalid override')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudentProfiles::route('/'),
        ];
    }
}
