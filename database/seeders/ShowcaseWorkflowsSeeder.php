<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AllowanceFrequency;
use App\Enums\AppealStatus;
use App\Enums\AppealType;
use App\Enums\ApplicationStatus;
use App\Enums\EvaluationStatus;
use App\Enums\EvaluationType;
use App\Enums\ExternalTokenStatus;
use App\Enums\LogbookMonthStatus;
use App\Enums\PlacementStatus;
use App\Enums\PresentationStatus;
use App\Models\Appeal;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\Evaluation;
use App\Models\EvaluationItem;
use App\Models\EvaluationRubric;
use App\Models\ExternalAccessToken;
use App\Models\InternshipOpening;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Models\Presentation;
use App\Models\ReportDuty;
use App\Models\Semester;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShowcaseWorkflowsSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::query()->where('code', '2026-S2')->firstOrFail();
        $admin = User::query()->where('email', 'intra.admin@utn.test')->firstOrFail();
        $usvRazak = User::query()->where('email', 'usv.razak@utn.test')->firstOrFail();

        $nusantara = Company::query()->where('ssm_number', '201901012345 (1321673-X)')->firstOrFail();
        $sinar = Company::query()->where('ssm_number', '202001023456 (1379812-K)')->firstOrFail();
        $nadiaHr = CompanyContact::query()->where('email', 'nadia.hr@nusantaracloud.test')->firstOrFail();
        $danielCsv = CompanyContact::query()->where('email', 'daniel.csv@nusantaracloud.test')->firstOrFail();
        $hafizHr = CompanyContact::query()->where('email', 'hafiz.hr@sinarcyber.test')->firstOrFail();

        // 1. Showcase Student Aiman Hakim (INTRA_ACTIVE at Nusantara Cloud Systems)
        $aiman = StudentProfile::query()->where('student_id_no', 'UTN202300101')->firstOrFail();
        $aimanOpening = InternshipOpening::query()->where('company_id', $nusantara->id)->where('title', 'like', '%Laravel%')->firstOrFail();

        $aimanApp = Application::query()->updateOrCreate(
            ['reference_no' => 'UTN/INTRA/2026-S2/0001'],
            [
                'semester_id' => $semester->id,
                'student_profile_id' => $aiman->id,
                'company_id' => $nusantara->id,
                'internship_opening_id' => $aimanOpening->id,
                'contact_id' => $nadiaHr->id,
                'duration_weeks' => 18,
                'status' => ApplicationStatus::AcceptedByStudent,
                'hr_facilities_provided' => true,
                'hr_accommodation_provided' => false,
                'hr_allowance_amount' => 1200.00,
                'hr_allowance_frequency' => AllowanceFrequency::Monthly,
                'hr_report_same_address' => true,
                'hr_responded_by' => $nadiaHr->user_id,
                'hr_responded_at' => now()->subWeeks(8),
                'student_responded_at' => now()->subWeeks(7),
            ]
        );

        $startDate = now()->subWeeks(6)->startOfDay();
        $endDate = $startDate->copy()->addDays((18 * 7) - 1);

        $placement = Placement::query()->updateOrCreate(
            ['application_id' => $aimanApp->id],
            [
                'semester_id' => $semester->id,
                'student_profile_id' => $aiman->id,
                'company_id' => $nusantara->id,
                'hr_contact_id' => $nadiaHr->id,
                'csv_contact_id' => $danielCsv->id,
                'usv_user_id' => $usvRazak->id,
                'status' => PlacementStatus::IntraActive,
                'confirmed_by' => $admin->id,
                'confirmed_at' => now()->subWeeks(7),
                'usv_assigned_by' => $admin->id,
                'usv_assigned_at' => now()->subWeeks(7),
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ]
        );

        ReportDuty::query()->updateOrCreate(
            ['placement_id' => $placement->id],
            [
                'student_practical_address' => 'No. 24, Jalan Teknokrat 4, Cyberjaya',
                'student_state' => 'Selangor',
                'student_city' => 'Cyberjaya',
                'student_postcode' => '63000',
                'student_contact_no' => '011-2345600',
                'student_report_duty_date' => $startDate->toDateString(),
                'student_submitted_at' => $startDate->copy()->addDays(2),
                'chr_main_office_confirmed' => true,
                'chr_site_address_different' => false,
                'chr_company_branch' => 'Cyberjaya HQ',
                'chr_assigned_csv_contact_id' => $danielCsv->id,
                'chr_submitted_by' => $nadiaHr->user_id,
                'chr_submitted_at' => $startDate->copy()->addDays(3),
            ]
        );

        // Month-1 (ACKNOWLEDGED_LOCKED with 16 daily entries)
        $m1Start = $startDate->copy();
        $m1End = $m1Start->copy()->addDays(27);
        $month1 = LogbookMonth::query()->updateOrCreate(
            ['placement_id' => $placement->id, 'month_number' => 1],
            [
                'start_date' => $m1Start->toDateString(),
                'end_date' => $m1End->toDateString(),
                'title' => 'Onboarding, Laravel API Architecture & Database Indexing',
                'student_remarks' => 'Completed onboarding, set up local CI, and delivered the authentication and role-scoping API endpoints.',
                'status' => LogbookMonthStatus::AcknowledgedLocked,
                'submitted_at' => $m1End->copy()->addDay(),
                'csv_acknowledged_by' => $danielCsv->user_id,
                'csv_acknowledged_at' => $m1End->copy()->addDays(2),
                'csv_remarks' => 'Consistent progress and clean pull requests during Month 1.',
            ]
        );

        for ($d = 0; $d < 16; $d++) {
            $entryDate = $m1Start->copy()->addDays($d);
            LogbookEntry::query()->updateOrCreate(
                ['placement_id' => $placement->id, 'entry_date' => $entryDate->toDateString()],
                [
                    'logbook_month_id' => $month1->id,
                    'title' => 'Month-1 Day '.($d + 1).': Backend Sprint Task',
                    'task_description' => 'Implemented REST endpoint enhancements and reviewed database indexing plans with senior engineer.',
                    'activities_produced' => 'Submitted tested Laravel service code and updated OpenAPI endpoint documentation.',
                    'comments_conclusion' => 'Gained stronger understanding of query optimization and team code reviews.',
                    'is_locked' => true,
                ]
            );
        }

        // Month-2 (DRAFT with 12 daily entries — ready for AI Copilot & Monthly Summary in Phase 3)
        $m2Start = $m1End->copy()->addDay();
        $m2End = $m2Start->copy()->addDays(27);
        $month2 = LogbookMonth::query()->updateOrCreate(
            ['placement_id' => $placement->id, 'month_number' => 2],
            [
                'start_date' => $m2Start->toDateString(),
                'end_date' => $m2End->toDateString(),
                'status' => LogbookMonthStatus::Draft,
            ]
        );

        for ($d = 0; $d < 12; $d++) {
            $entryDate = $m2Start->copy()->addDays($d);
            LogbookEntry::query()->updateOrCreate(
                ['placement_id' => $placement->id, 'entry_date' => $entryDate->toDateString()],
                [
                    'logbook_month_id' => $month2->id,
                    'title' => 'Month-2 Day '.($d + 1).': Integration & Automated Testing',
                    'task_description' => 'Built automated Pest test suites for order webhooks and fixed edge-case validation bugs.',
                    'activities_produced' => 'Added 14 feature assertions and resolved two QA staging issues.',
                    'comments_conclusion' => 'Improved confidence in regression testing prior to sprint demos.',
                    'is_locked' => false,
                ]
            );
        }

        // Month-3 (0 entries — ready to verify zero-entry summary guard in Phase 3)
        $m3Start = $m2End->copy()->addDay();
        LogbookMonth::query()->updateOrCreate(
            ['placement_id' => $placement->id, 'month_number' => 3],
            [
                'start_date' => $m3Start->toDateString(),
                'end_date' => $m3Start->copy()->addDays(27)->toDateString(),
                'status' => LogbookMonthStatus::Draft,
            ]
        );

        // Evaluation 1 (SUBMITTED_LOCKED with seeded rubric items) & Evaluation 2 (DRAFT)
        $eval1 = Evaluation::query()->updateOrCreate(
            ['placement_id' => $placement->id, 'eval_type' => EvaluationType::Eval1->value],
            [
                'evaluator_user_id' => $danielCsv->user_id,
                'status' => EvaluationStatus::SubmittedLocked,
                'total_score' => 87.00,
                'supervisor_remark' => 'Demonstrates solid Laravel fundamentals and strong willingness to learn.',
                'recommendation_improvement' => 'Continue improving proactive communication during architecture discussions.',
                'submitted_at' => now()->subDays(10),
                'locked_at' => now()->subDays(10),
            ]
        );

        $eval1Scores = [
            'E1_A1' => 4.0,
            'E1_A2' => 5.0,
            'E1_B1' => 4.0,
            'E1_B2' => 5.0,
            'E1_C1' => 4.0,
            'E1_C2' => 4.0,
        ];
        $eval1Rubrics = EvaluationRubric::query()
            ->where('eval_type', EvaluationType::Eval1->value)
            ->where('is_active', true)
            ->get();

        foreach ($eval1Rubrics as $rubric) {
            $raw = $eval1Scores[$rubric->criterion_code] ?? 4.0;
            $weighted = round(($raw / max(0.01, (float) $rubric->max_score)) * (float) $rubric->weight_percent, 2);
            EvaluationItem::query()->updateOrCreate(
                ['evaluation_id' => $eval1->id, 'rubric_id' => $rubric->id],
                [
                    'score' => $raw,
                    'weighted_score' => $weighted,
                ]
            );
        }

        Evaluation::query()->updateOrCreate(
            ['placement_id' => $placement->id, 'eval_type' => EvaluationType::Eval2->value],
            [
                'evaluator_user_id' => $danielCsv->user_id,
                'status' => EvaluationStatus::Draft,
            ]
        );

        Presentation::query()->updateOrCreate(
            ['placement_id' => $placement->id],
            [
                'usv_user_id' => $usvRazak->id,
                'scheduled_at' => now()->addWeeks(2)->setTime(10, 0),
                'venue_or_link' => 'Block A Seminar Room 3 (Hybrid Link in LMS)',
                'panel_members' => 'Assoc. Prof. Ir. Razak Hamdan, Ts. Dr. Tan Mei Ling',
                'status' => PresentationStatus::Scheduled,
                'notes' => 'Prepare 15-minute slide deck covering key deliverables and lessons learned.',
            ]
        );

        // 2. Showcase Student Nurul Izzah (OFFERED at Nusantara Cloud + SUBMITTED sibling at Sinar CyberDefense)
        $nurul = StudentProfile::query()->where('student_id_no', 'UTN202300102')->firstOrFail();
        $nurulNusantaraOpening = InternshipOpening::query()->where('company_id', $nusantara->id)->where('title', 'like', '%Security%')->firstOrFail();
        $nurulSinarOpening = InternshipOpening::query()->where('company_id', $sinar->id)->where('title', 'like', '%SOC%')->firstOrFail();

        Application::query()->updateOrCreate(
            ['reference_no' => 'UTN/INTRA/2026-S2/0002'],
            [
                'semester_id' => $semester->id,
                'student_profile_id' => $nurul->id,
                'company_id' => $nusantara->id,
                'internship_opening_id' => $nurulNusantaraOpening->id,
                'contact_id' => $nadiaHr->id,
                'duration_weeks' => 18,
                'status' => ApplicationStatus::Offered,
                'hr_facilities_provided' => true,
                'hr_accommodation_provided' => false,
                'hr_allowance_amount' => 1300.00,
                'hr_allowance_frequency' => AllowanceFrequency::Monthly,
                'hr_report_same_address' => true,
                'student_response_deadline' => now()->addDays(10),
                'hr_responded_by' => $nadiaHr->user_id,
                'hr_responded_at' => now()->subDay(),
            ]
        );

        Application::query()->updateOrCreate(
            ['reference_no' => 'UTN/INTRA/2026-S2/0003'],
            [
                'semester_id' => $semester->id,
                'student_profile_id' => $nurul->id,
                'company_id' => $sinar->id,
                'internship_opening_id' => $nurulSinarOpening->id,
                'contact_id' => $hafizHr->id,
                'duration_weeks' => 18,
                'status' => ApplicationStatus::Submitted,
            ]
        );

        // 3. Showcase Student Chong Wei Ming (PENDING INELIGIBILITY_OVERRIDE Appeal) + 1 resolved example
        $chong = StudentProfile::query()->where('student_id_no', 'UTN202300103')->firstOrFail();
        Appeal::query()->updateOrCreate(
            ['student_profile_id' => $chong->id, 'appeal_type' => AppealType::IneligibilityOverride->value, 'status' => AppealStatus::Pending->value],
            [
                'semester_id' => $semester->id,
                'reason' => 'CGPA is 2.38 due to a medical absence last semester; seeking Unit INTRA approval to apply this intake.',
            ]
        );

        $harith = StudentProfile::query()->where('student_id_no', 'UTN202300112')->firstOrFail();
        Appeal::query()->updateOrCreate(
            ['student_profile_id' => $harith->id, 'appeal_type' => AppealType::LateApplication->value, 'status' => AppealStatus::Approved->value],
            [
                'semester_id' => $semester->id,
                'reason' => 'Late submission due to academic credit transfer verification.',
                'reviewed_by' => $admin->id,
                'review_remark' => 'Verified with Academic Office; approved.',
                'reviewed_at' => now()->subDays(5),
            ]
        );

        // 4. Historical EXPIRED and REVOKED Zero-Trust token rows (live token issuance activates in Phase 2)
        ExternalAccessToken::query()->updateOrCreate(
            ['token_hash' => hash('sha256', 'demo-expired-token-seed-v1')],
            [
                'uuid' => (string) Str::uuid(),
                'user_id' => $danielCsv->user_id,
                'company_id' => $nusantara->id,
                'contact_id' => $danielCsv->id,
                'role_scope' => 'company_supervisor',
                'action_scope' => 'PORTAL_ACCESS',
                'status' => ExternalTokenStatus::Expired,
                'expires_at' => now()->subHours(2),
                'issued_by' => $admin->id,
            ]
        );

        ExternalAccessToken::query()->updateOrCreate(
            ['token_hash' => hash('sha256', 'demo-revoked-token-seed-v1')],
            [
                'uuid' => (string) Str::uuid(),
                'user_id' => $danielCsv->user_id,
                'company_id' => $nusantara->id,
                'contact_id' => $danielCsv->id,
                'role_scope' => 'company_supervisor',
                'action_scope' => 'EVALUATION',
                'status' => ExternalTokenStatus::Revoked,
                'expires_at' => now()->subHour(),
                'revoked_at' => now()->subMinutes(45),
                'revoked_by' => $nadiaHr->user_id,
                'revoke_reason' => 'Superseded by re-assigned supervisor link.',
                'issued_by' => $nadiaHr->user_id,
            ]
        );
    }
}
