<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\StudentProfileResource\Pages;

use App\Actions\Students\EnrollStudentAction;
use App\Actions\Students\ImportStudentsFromCsvAction;
use App\Filament\Admin\Resources\StudentProfileResource;
use App\Models\Programme;
use App\Models\Semester;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ManageStudentProfiles extends ManageRecords
{
    protected static string $resource = StudentProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_student')
                ->label('Add Student')
                ->icon(Heroicon::UserPlus)
                ->color('primary')
                ->modalDescription('Creates the student account with no password and emails a secure link so the student can set their own password.')
                ->schema([
                    TextInput::make('name')->label('Full Name')->required()->maxLength(150),
                    TextInput::make('email')->label('Student Email')->email()->required()->maxLength(191),
                    TextInput::make('student_id_no')->label('Student ID')->required()->maxLength(30)->placeholder('UTN202400201'),
                    Select::make('programme_id')
                        ->label('Programme')
                        ->options(fn () => Programme::query()->where('is_active', true)->orderBy('code')->pluck('name', 'id'))
                        ->required(),
                    Select::make('semester_id')
                        ->label('Intake Semester')
                        ->options(fn () => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->pluck('name', 'id'))
                        ->default(fn () => Semester::query()->where('is_active', true)->value('id'))
                        ->required(),
                    TextInput::make('nric')->label('NRIC (12 digits)')->required()->maxLength(20)->placeholder('030415-10-5123'),
                    TextInput::make('cgpa')->label('CGPA')->numeric()->minValue(0)->maxValue(4)->step(0.01)->required(),
                    TextInput::make('phone')->label('Phone')->required()->maxLength(25)->placeholder('012-3456789'),
                ])
                ->action(function (array $data, EnrollStudentAction $enrollAction): void {
                    try {
                        $profile = $enrollAction->execute($data, auth('web')->user());
                        Notification::make()
                            ->title('Student enrolled & set-password email sent')
                            ->body("{$profile->student_id_no} ({$profile->user->email}) will receive a link to set their password.")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Enrollment failed')->body($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('import_csv')
                ->label('Import CSV')
                ->icon(Heroicon::ArrowUpTray)
                ->color('gray')
                ->modalDescription('Upload a CSV with headers: name, email, student_id_no, programme_code, nric, cgpa, phone (optional: semester_code). Each imported student receives a set-password email.')
                ->schema([
                    Select::make('default_semester_id')
                        ->label('Default Intake Semester')
                        ->options(fn () => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->pluck('name', 'id'))
                        ->default(fn () => Semester::query()->where('is_active', true)->value('id'))
                        ->required(),
                    FileUpload::make('csv_file')
                        ->label('CSV File')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->storeFiles(false)
                        ->required()
                        ->maxSize(2048),
                ])
                ->action(function (array $data, ImportStudentsFromCsvAction $importAction): void {
                    try {
                        $uploaded = $data['csv_file'] ?? null;
                        if (! $uploaded instanceof UploadedFile) {
                            throw new \InvalidArgumentException('Please upload a valid CSV file.');
                        }

                        $result = $importAction->execute(
                            filePath: $uploaded->getRealPath(),
                            defaultSemesterId: (int) $data['default_semester_id'],
                            admin: auth('web')->user(),
                        );

                        $body = "{$result['created']} student(s) enrolled and emailed.";
                        if ($result['failed'] > 0) {
                            $sampleErrors = implode(' | ', array_slice($result['errors'], 0, 5));
                            $body .= " {$result['failed']} row(s) skipped: {$sampleErrors}";
                        }

                        Notification::make()
                            ->title('CSV Import Completed')
                            ->body($body)
                            ->color($result['failed'] > 0 ? 'warning' : 'success')
                            ->persistent($result['failed'] > 0)
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('CSV import failed')->body($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('download_csv_template')
                ->label('CSV Template')
                ->icon(Heroicon::DocumentArrowDown)
                ->color('gray')
                ->action(function (): StreamedResponse {
                    return response()->streamDownload(function (): void {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['name', 'email', 'student_id_no', 'programme_code', 'nric', 'cgpa', 'phone', 'semester_code']);
                        fputcsv($out, ['Ali bin Ahmad', 'ali.ahmad@student.utn.test', 'UTN202400201', 'BSE', '040512-10-1234', '3.45', '012-3456789', '2026-S2']);
                        fclose($out);
                    }, 'intralink_students_template.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
        ];
    }
}
