<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Models\Programme;
use App\Models\Semester;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use InvalidArgumentException;
use Throwable;

class ImportStudentsFromCsvAction
{
    /** @var list<string> */
    public const REQUIRED_HEADERS = [
        'name',
        'email',
        'student_id_no',
        'programme_code',
        'nric',
        'cgpa',
        'phone',
    ];

    public function __construct(
        private readonly EnrollStudentAction $enrollStudent,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * Imports students from a CSV file path. Each valid row is enrolled with
     * password = NULL and sent a set-password email. Row-level errors are
     * collected without aborting valid rows.
     *
     * @return array{created: int, failed: int, errors: list<string>}
     */
    public function execute(string $filePath, int $defaultSemesterId, User $admin): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new InvalidArgumentException('Uploaded CSV file could not be read.');
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new InvalidArgumentException('Unable to open CSV file.');
        }

        $rawHeaders = fgetcsv($handle);
        if (! is_array($rawHeaders) || $rawHeaders === []) {
            fclose($handle);
            throw new InvalidArgumentException('CSV file is empty or missing headers.');
        }

        // Strip UTF-8 BOM if present on first header
        $headers = array_map(
            static fn ($h): string => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            $rawHeaders
        );

        $missing = array_diff(self::REQUIRED_HEADERS, $headers);
        if ($missing !== []) {
            fclose($handle);
            throw new InvalidArgumentException('Missing required CSV column(s): '.implode(', ', $missing));
        }

        $programmesByCode = Programme::query()
            ->pluck('id', 'code')
            ->mapWithKeys(fn ($id, $code) => [strtoupper((string) $code) => (int) $id])
            ->all();

        $semestersByCode = Semester::query()
            ->pluck('id', 'code')
            ->mapWithKeys(fn ($id, $code) => [strtoupper((string) $code) => (int) $id])
            ->all();

        $created = 0;
        $failed = 0;
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip completely blank lines
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            try {
                $progCode = strtoupper($assoc['programme_code'] ?? '');
                if (! isset($programmesByCode[$progCode])) {
                    throw new InvalidArgumentException("Unknown programme_code '{$progCode}'.");
                }

                $semId = $defaultSemesterId;
                $semCode = strtoupper($assoc['semester_code'] ?? '');
                if ($semCode !== '') {
                    if (! isset($semestersByCode[$semCode])) {
                        throw new InvalidArgumentException("Unknown semester_code '{$semCode}'.");
                    }
                    $semId = $semestersByCode[$semCode];
                }

                $this->enrollStudent->execute([
                    'name' => $assoc['name'],
                    'email' => $assoc['email'],
                    'student_id_no' => $assoc['student_id_no'],
                    'programme_id' => $programmesByCode[$progCode],
                    'semester_id' => $semId,
                    'nric' => $assoc['nric'],
                    'cgpa' => $assoc['cgpa'],
                    'phone' => $assoc['phone'],
                ], $admin);

                $created++;
            } catch (Throwable $e) {
                $failed++;
                $errors[] = "Row {$rowNumber}: {$e->getMessage()}";
            }
        }

        fclose($handle);

        $this->audit->record(
            eventType: 'student.csv_imported',
            subjectType: 'StudentProfile',
            subjectId: null,
            after: [
                'created_count' => $created,
                'failed_count' => $failed,
                'default_semester_id' => $defaultSemesterId,
            ],
            actor: $admin,
        );

        return [
            'created' => $created,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }
}
