<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditLogsSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('audit_logs')->exists()) {
            return;
        }

        $audit = app(HashChainedAuditService::class);
        $admin = User::query()->where('email', 'intra.admin@utn.test')->first();
        $usv = User::query()->where('email', 'usv.razak@utn.test')->first();

        $events = [
            ['system.initialized', 'System', 0, null, ['branding' => 'Universiti Teknologi Nusantara', 'excluded_roles' => ['CIL']], 'Initial INTRALink bootstrap', null, 'system'],
            ['settings.seeded', 'SystemSetting', 1, null, ['recommender_sum' => 100, 'grading_sum' => 100], 'Default confirmed weights seeded', $admin, 'intra_admin'],
            ['company.approved', 'Company', 1, ['verification_status' => 'PENDING'], ['verification_status' => 'VERIFIED'], 'SSM verified for Nusantara Cloud Systems', $admin, 'intra_admin'],
            ['company_contact.verified', 'CompanyContact', 1, ['is_active' => false], ['is_active' => true, 'role' => 'company_hr'], 'External passwordless HR account provisioned', $admin, 'intra_admin'],
            ['company_contact.verified', 'CompanyContact', 2, ['is_active' => false], ['is_active' => true, 'role' => 'company_supervisor'], 'External passwordless CSV account provisioned', $admin, 'intra_admin'],
            ['placement.confirmed', 'Placement', 1, ['status' => 'NONE'], ['status' => 'CONFIRMED'], 'Aiman Hakim placement confirmed', $admin, 'intra_admin'],
            ['placement.usv_assigned', 'Placement', 1, ['usv_user_id' => null], ['usv_user_id' => $usv?->id], 'Assigned Assoc. Prof. Ir. Razak Hamdan', $admin, 'intra_admin'],
            ['logbook_month.acknowledged_locked', 'LogbookMonth', 1, ['status' => 'PENDING_REVIEW'], ['status' => 'ACKNOWLEDGED_LOCKED', 'entries_locked' => 16], 'Month-1 logbook acknowledged and locked', null, 'company_supervisor'],
            ['evaluation.submitted', 'Evaluation', 1, ['status' => 'DRAFT'], ['status' => 'SUBMITTED_LOCKED', 'total_score' => 86.0], 'Mid-term evaluation locked', null, 'company_supervisor'],
        ];

        foreach ($events as [$eventType, $subjectType, $subjectId, $before, $after, $reason, $actor, $role]) {
            $audit->record(
                eventType: $eventType,
                subjectType: $subjectType,
                subjectId: $subjectId,
                before: $before,
                after: $after,
                reason: $reason,
                actor: $actor,
                actorRole: $role,
                actorIp: '127.0.0.1',
                userAgent: 'intralink-seeder',
            );
        }
    }
}
