<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByGuard = [
            'web' => [
                // Student [S]
                'briefings.attend',
                'companies.request',
                'contacts.request',
                'recommendations.view',
                'applications.create',
                'applications.respond_own',
                'cover_letter.download_own',
                'report_duty.submit_student',
                'logbook.manage_own',
                'logbook.use_ai_copilot',
                'policy_chatbot.ask',
                'industrial_report.upload_own',
                'appeals.submit_own',
                'grades.view_own_after_graded',
                // Unit INTRA [INTRA]
                'settings.manage',
                'semesters.manage',
                'programmes.manage',
                'rubrics.manage',
                'briefings.manage',
                'students.override_eligibility',
                'companies.verify',
                'contacts.verify',
                'placements.confirm',
                'placements.assign_usv',
                'appeals.decide',
                'evaluations.approve_amendment',
                'policy_docs.manage',
                'external_access.manage_all',
                'audit_logs.view',
                'audit_logs.verify_integrity',
                // University Supervisor [USV]
                'placements.view_assigned',
                'logbook.review_assigned',
                'evaluations.view_assigned_usv',
                'presentations.manage_assigned',
                'grading.submit_assigned',
                'industrial_report.download_assigned',
            ],
            'external' => [
                // Company HR [CHR]
                'company_profile.manage_own',
                'company_openings.manage_own',
                'applications.respond_company',
                'report_duty.submit_company',
                'csv_access.issue_company',
                'csv_access.revoke_company',
                // Company Supervisor [CSV]
                'supervisees.view_assigned',
                'logbook.acknowledge_assigned',
                'evaluations.submit_assigned_csv',
                'evaluations.request_amendment_csv',
            ],
        ];

        foreach ($permissionsByGuard as $guard => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, $guard);
            }
        }

        // Explicitly bind each role to its confirmed guard_name (Decision #1).
        // Chancellery [CIL] is explicitly excluded from INTRALink.
        $rolePermissions = [
            UserRole::Student->value => [
                'guard' => 'web',
                'permissions' => [
                    'briefings.attend',
                    'companies.request',
                    'contacts.request',
                    'recommendations.view',
                    'applications.create',
                    'applications.respond_own',
                    'cover_letter.download_own',
                    'report_duty.submit_student',
                    'logbook.manage_own',
                    'logbook.use_ai_copilot',
                    'policy_chatbot.ask',
                    'industrial_report.upload_own',
                    'appeals.submit_own',
                    'grades.view_own_after_graded',
                ],
            ],
            UserRole::IntraAdmin->value => [
                'guard' => 'web',
                'permissions' => $permissionsByGuard['web'],
            ],
            UserRole::UniversitySupervisor->value => [
                'guard' => 'web',
                'permissions' => [
                    'placements.view_assigned',
                    'logbook.review_assigned',
                    'evaluations.view_assigned_usv',
                    'presentations.manage_assigned',
                    'grading.submit_assigned',
                    'industrial_report.download_assigned',
                    'policy_chatbot.ask',
                ],
            ],
            UserRole::CompanyHr->value => [
                'guard' => 'external',
                'permissions' => [
                    'company_profile.manage_own',
                    'company_openings.manage_own',
                    'applications.respond_company',
                    'report_duty.submit_company',
                    'csv_access.issue_company',
                    'csv_access.revoke_company',
                ],
            ],
            UserRole::CompanySupervisor->value => [
                'guard' => 'external',
                'permissions' => [
                    'supervisees.view_assigned',
                    'logbook.acknowledge_assigned',
                    'evaluations.submit_assigned_csv',
                    'evaluations.request_amendment_csv',
                ],
            ],
        ];

        foreach ($rolePermissions as $roleName => $config) {
            $role = Role::findOrCreate($roleName, $config['guard']);
            $role->syncPermissions($config['permissions']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
