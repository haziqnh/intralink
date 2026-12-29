<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('migrates all INTRALink tables cleanly', function () {
    $expectedTables = [
        'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs',
        'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        'activity_log',
        'institutes', 'programmes', 'semesters', 'system_settings', 'skills',
        'student_profiles', 'student_skill', 'briefing_sessions', 'briefing_attendances',
        'companies', 'company_programme', 'company_skill', 'company_contacts',
        'internship_openings', 'opening_programme', 'opening_skill', 'alumni_placements',
        'documents', 'external_access_tokens', 'external_sessions', 'otp_challenges', 'mfa_devices',
        'applications', 'placements', 'report_duties', 'logbook_months', 'logbook_entries',
        'evaluation_rubrics', 'evaluations', 'evaluation_items', 'evaluation_amendment_requests',
        'appeals', 'presentations', 'policy_documents', 'policy_chunks',
        'recommendation_cache', 'audit_logs',
    ];

    foreach ($expectedTables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing table: {$table}");
    }
});

it('seeds dual-guard Spatie roles safely and assigns roles in CLI/test context', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::where('name', UserRole::Student->value)->where('guard_name', 'web')->exists())->toBeTrue()
        ->and(Role::where('name', UserRole::IntraAdmin->value)->where('guard_name', 'web')->exists())->toBeTrue()
        ->and(Role::where('name', UserRole::UniversitySupervisor->value)->where('guard_name', 'web')->exists())->toBeTrue()
        ->and(Role::where('name', UserRole::CompanyHr->value)->where('guard_name', 'external')->exists())->toBeTrue()
        ->and(Role::where('name', UserRole::CompanySupervisor->value)->where('guard_name', 'external')->exists())->toBeTrue()
        ->and(Role::where('name', 'chancellery')->exists())->toBeFalse()
        ->and(Role::where('name', 'cil')->exists())->toBeFalse();

    $student = User::factory()->create();
    $student->assignRole(UserRole::Student->value);

    $hr = User::factory()->external()->create();
    $hr->assignRole(UserRole::CompanyHr->value);

    expect($student->hasRole(UserRole::Student->value, 'web'))->toBeTrue()
        ->and($hr->hasRole(UserRole::CompanyHr->value, 'external'))->toBeTrue()
        ->and($hr->password)->toBeNull()
        ->and($hr->hasRole(UserRole::CompanyHr->value, 'web'))->toBeFalse();
});

it('seeds confirmed default recommender, grading, and visibility settings', function () {
    $this->seed(SystemSettingsSeeder::class);

    expect(SystemSetting::getValue('recommender.weights'))->toEqual([
        'programme' => 25,
        'skills_exact' => 20,
        'cgpa' => 15,
        'semantic' => 15,
        'alumni' => 15,
        'location_mode' => 10,
    ])->and(SystemSetting::getValue('grading.final_weights'))->toEqual([
        'csv_eval1' => 20,
        'csv_eval2' => 30,
        'usv_report' => 25,
        'usv_logbook' => 15,
        'usv_presentation' => 10,
    ])->and(SystemSetting::getValue('security.hide_csv_evaluations_until_graded'))->toBeTrue();
});

it('enforces MySQL 8 triggers blocking raw SQL UPDATE and DELETE on audit_logs', function () {
    $now = now()->utc()->format('Y-m-d H:i:s.u');
    $zero = str_repeat('0', 64);

    DB::table('audit_logs')->insert([
        'event_uuid' => (string) Str::uuid(),
        'event_type' => 'system.phase0_probe',
        'actor_id' => null,
        'actor_role' => 'system',
        'subject_type' => 'System',
        'subject_id' => 0,
        'prev_hash' => $zero,
        'hash' => hash('sha256', 'probe|'.$zero),
        'created_at' => $now,
    ]);

    expect(fn () => DB::table('audit_logs')->update(['event_type' => 'tampered']))
        ->toThrow(Illuminate\Database\QueryException::class, 'append-only');

    expect(fn () => DB::table('audit_logs')->delete())
        ->toThrow(Illuminate\Database\QueryException::class, 'append-only');
});
