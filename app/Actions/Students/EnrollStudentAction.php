<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EnrollStudentAction
{
    public function __construct(
        private readonly SendStudentPasswordSetupAction $sendPasswordSetup,
        private readonly HashChainedAuditService $audit,
    ) {}

    public static function blindIndex(string $normalizedNric): string
    {
        $blindKey = config('intralink.blind_index_key')
            ?: hash_hmac('sha256', 'intralink-nric-blind', (string) config('app.key'));

        return hash_hmac('sha256', $normalizedNric, $blindKey);
    }

    public static function normalizeNric(string $nric): string
    {
        $digits = preg_replace('/\D/', '', $nric) ?? '';
        if (strlen($digits) !== 12) {
            throw new InvalidArgumentException('NRIC must contain exactly 12 digits (e.g., 030415-10-5123).');
        }

        return $digits;
    }

    /**
     * Enrolls a new student with password = NULL and emails them a secure
     * expiring link to set their own password.
     *
     * @param  array{name: string, email: string, student_id_no: string, programme_id: int, semester_id: int, nric: string, cgpa: float|string, phone: string}  $data
     */
    public function execute(array $data, User $admin): StudentProfile
    {
        $name = trim($data['name']);
        $email = strtolower(trim($data['email']));
        $studentIdNo = strtoupper(trim($data['student_id_no']));
        $rawNric = trim($data['nric']);
        $normalizedNric = self::normalizeNric($rawNric);
        $formattedNric = substr($normalizedNric, 0, 6).'-'.substr($normalizedNric, 6, 2).'-'.substr($normalizedNric, 8, 4);
        $blindIndex = self::blindIndex($normalizedNric);
        $cgpa = (float) $data['cgpa'];
        $phone = trim($data['phone']);

        if ($name === '' || $studentIdNo === '' || $phone === '') {
            throw new InvalidArgumentException('Name, Student ID, and phone number are required.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email address: {$email}");
        }

        if ($cgpa < 0.00 || $cgpa > 4.00) {
            throw new InvalidArgumentException('CGPA must be between 0.00 and 4.00.');
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            throw new DomainException("An account with email {$email} already exists.");
        }

        if (StudentProfile::query()->where('student_id_no', $studentIdNo)->exists()) {
            throw new DomainException("Student ID {$studentIdNo} already exists.");
        }

        if (StudentProfile::query()->where('nric_blind_index', $blindIndex)->exists()) {
            throw new DomainException('A student with this NRIC already exists.');
        }

        $programme = Programme::query()->findOrFail((int) $data['programme_id']);
        $semester = Semester::query()->findOrFail((int) $data['semester_id']);

        $profile = DB::transaction(function () use (
            $name,
            $email,
            $studentIdNo,
            $formattedNric,
            $normalizedNric,
            $blindIndex,
            $cgpa,
            $phone,
            $programme,
            $semester,
            $admin
        ): StudentProfile {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => null,
                'is_external' => false,
                'status' => UserStatus::Active,
                'email_verified_at' => null,
            ]);

            $user->assignRole(UserRole::Student->value);

            $profile = StudentProfile::query()->create([
                'user_id' => $user->id,
                'programme_id' => $programme->id,
                'semester_id' => $semester->id,
                'student_id_no' => $studentIdNo,
                'nric_encrypted' => $formattedNric,
                'nric_last4' => substr($normalizedNric, -4),
                'nric_blind_index' => $blindIndex,
                'cgpa' => $cgpa,
                'phone' => $phone,
                'briefing_attended' => false,
                'eligibility_override' => false,
            ]);

            $this->audit->record(
                eventType: 'student.enrolled',
                subjectType: 'StudentProfile',
                subjectId: $profile->id,
                after: [
                    'student_id_no' => $profile->student_id_no,
                    'email' => $email,
                    'programme_code' => $programme->code,
                    'semester_code' => $semester->code,
                ],
                actor: $admin,
            );

            return $profile->refresh();
        });

        // Dispatch set-password email after transaction commits
        $this->sendPasswordSetup->execute($profile, $admin, recordAudit: false);

        return $profile;
    }
}
