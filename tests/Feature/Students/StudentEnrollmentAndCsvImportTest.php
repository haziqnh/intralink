<?php

declare(strict_types=1);

use App\Actions\Audit\VerifyAuditChainAction;
use App\Actions\Students\EnrollStudentAction;
use App\Actions\Students\ImportStudentsFromCsvAction;
use App\Actions\Students\SendStudentPasswordSetupAction;
use App\Enums\UserRole;
use App\Mail\StudentSetPasswordMail;
use App\Models\AuditLog;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    $this->seed(DatabaseSeeder::class);
});

it('enrolls a single student with null password, encrypted NRIC, emails set-password link, and completes activation flow', function () {
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $programme = Programme::where('code', 'BSE')->firstOrFail();
    $semester = Semester::where('code', '2026-S2')->firstOrFail();

    $profile = app(EnrollStudentAction::class)->execute([
        'name' => 'Faris Hakim bin Azlan',
        'email' => 'faris.hakim@student.utn.test',
        'student_id_no' => 'UTN202400301',
        'programme_id' => $programme->id,
        'semester_id' => $semester->id,
        'nric' => '040512101234',
        'cgpa' => '3.62',
        'phone' => '012-9876543',
    ], $admin);

    $user = $profile->user;

    expect($user->password)->toBeNull()
        ->and($user->is_external)->toBeFalse()
        ->and($user->hasRole(UserRole::Student->value, 'web'))->toBeTrue()
        ->and($profile->nric)->toBe('040512-10-1234')
        ->and($profile->nric_last4)->toBe('1234')
        ->and($profile->briefing_attended)->toBeFalse();

    $rawEncrypted = DB::table('student_profiles')->where('id', $profile->id)->value('nric_encrypted');
    expect($rawEncrypted)->not->toContain('040512-10-1234');

    $setupUrl = null;
    Mail::assertSent(StudentSetPasswordMail::class, function (StudentSetPasswordMail $mail) use (&$setupUrl, $user): bool {
        $setupUrl = $mail->setupUrl;

        return $mail->hasTo($user->email);
    });

    // Extract token from emailed setup URL
    $path = (string) parse_url((string) $setupUrl, PHP_URL_PATH);
    $token = basename($path);

    $this->get((string) $setupUrl)->assertOk()->assertSee('Set Your Password');

    $this->post(route('student.password.setup.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'MyNewPass#2026',
        'password_confirmation' => 'MyNewPass#2026',
    ])->assertRedirect(route('student.login'))
        ->assertSessionHas('status');

    // Student can now log in with their chosen password
    $this->post(route('student.login.store'), [
        'email' => $user->email,
        'password' => 'MyNewPass#2026',
    ])->assertRedirect(route('student.dashboard'));

    expect(AuditLog::where('event_type', 'student.enrolled')->where('subject_id', $profile->id)->exists())->toBeTrue()
        ->and(AuditLog::where('event_type', 'student.password_set')->where('subject_id', $user->id)->exists())->toBeTrue()
        ->and(app(VerifyAuditChainAction::class)->execute()->intact)->toBeTrue();
});

it('rejects duplicate email, student ID, and NRIC during enrollment', function () {
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $programme = Programme::where('code', 'BSE')->firstOrFail();
    $semester = Semester::where('code', '2026-S2')->firstOrFail();
    $existing = StudentProfile::where('student_id_no', 'UTN202300101')->with('user')->firstOrFail();
    $enroll = app(EnrollStudentAction::class);

    // Duplicate email
    expect(fn () => $enroll->execute([
        'name' => 'Dup Email',
        'email' => $existing->user->email,
        'student_id_no' => 'UTN202400991',
        'programme_id' => $programme->id,
        'semester_id' => $semester->id,
        'nric' => '040101-10-9991',
        'cgpa' => '3.20',
        'phone' => '012-1111111',
    ], $admin))->toThrow(DomainException::class, 'already exists');

    // Duplicate Student ID
    expect(fn () => $enroll->execute([
        'name' => 'Dup ID',
        'email' => 'dup.id@student.utn.test',
        'student_id_no' => $existing->student_id_no,
        'programme_id' => $programme->id,
        'semester_id' => $semester->id,
        'nric' => '040101-10-9992',
        'cgpa' => '3.20',
        'phone' => '012-1111111',
    ], $admin))->toThrow(DomainException::class, 'already exists');

    // Duplicate NRIC
    expect(fn () => $enroll->execute([
        'name' => 'Dup NRIC',
        'email' => 'dup.nric@student.utn.test',
        'student_id_no' => 'UTN202400993',
        'programme_id' => $programme->id,
        'semester_id' => $semester->id,
        'nric' => $existing->nric,
        'cgpa' => '3.20',
        'phone' => '012-1111111',
    ], $admin))->toThrow(DomainException::class, 'NRIC already exists');
});

it('bulk imports valid students from CSV, skips invalid rows with errors, and sends set-password emails', function () {
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();
    $semester = Semester::where('code', '2026-S2')->firstOrFail();

    $csvContent = implode("\n", [
        'name,email,student_id_no,programme_code,nric,cgpa,phone,semester_code',
        'Siti Hajar,siti.hajar@student.utn.test,UTN202400401,BSE,040202-10-2222,3.55,013-1112222,2026-S2',
        'Jason Tan,jason.tan@student.utn.test,UTN202400402,BCT,040303-14-3333,3.70,014-2223333,',
        'Bad Prog,bad.prog@student.utn.test,UTN202400403,INVALID,040404-07-4444,3.10,015-3334444,',
        'Bad Nric,bad.nric@student.utn.test,UTN202400404,BAIT,12345,3.20,016-4445555,',
    ]);

    $tmpPath = tempnam(sys_get_temp_dir(), 'intralink_csv_');
    file_put_contents($tmpPath, $csvContent);

    try {
        $result = app(ImportStudentsFromCsvAction::class)->execute($tmpPath, $semester->id, $admin);
    } finally {
        @unlink($tmpPath);
    }

    expect($result['created'])->toBe(2)
        ->and($result['failed'])->toBe(2)
        ->and($result['errors'])->toHaveCount(2);

    Mail::assertSent(StudentSetPasswordMail::class, 2);
    Mail::assertSent(StudentSetPasswordMail::class, fn ($m) => $m->hasTo('siti.hajar@student.utn.test'));
    Mail::assertSent(StudentSetPasswordMail::class, fn ($m) => $m->hasTo('jason.tan@student.utn.test'));

    expect(AuditLog::where('event_type', 'student.csv_imported')->exists())->toBeTrue();

    // Resend password setup email works & logs audit event
    $sitiProfile = StudentProfile::where('student_id_no', 'UTN202400401')->firstOrFail();
    Mail::fake();
    app(SendStudentPasswordSetupAction::class)->execute($sitiProfile, $admin);
    Mail::assertSent(StudentSetPasswordMail::class, fn ($m) => $m->hasTo('siti.hajar@student.utn.test'));
    expect(AuditLog::where('event_type', 'student.password_setup_sent')->where('subject_id', $sitiProfile->id)->exists())->toBeTrue();
});

it('renders Add Student and Import CSV controls on INTRA Admin student profiles page', function () {
    $admin = User::where('email', 'intra.admin@utn.test')->firstOrFail();

    $this->actingAs($admin, 'web')
        ->get('/admin/student-profiles')
        ->assertOk()
        ->assertSee('Add Student')
        ->assertSee('Import CSV')
        ->assertSee('CSV Template');
});

it('lets student edit their own career interests from the dashboard', function () {
    $aimanUser = User::where('email', 'aiman.hakim@student.utn.test')->firstOrFail();

    \Livewire\Livewire::actingAs($aimanUser, 'web')
        ->test(\App\Livewire\Student\DashboardOverview::class)
        ->set('careerInterests', 'Distributed systems and Go microservices')
        ->call('saveCareerInterests')
        ->assertSee('Career interests updated');

    expect($aimanUser->studentProfile->refresh()->career_interests)
        ->toBe('Distributed systems and Go microservices');
});
