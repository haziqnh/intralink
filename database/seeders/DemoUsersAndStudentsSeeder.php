<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProficiencyLevel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\BriefingAttendance;
use App\Models\BriefingSession;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersAndStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::query()->where('code', '2026-S2')->firstOrFail();
        $password = Hash::make('IntraLink#2026');
        $blindKey = config('intralink.blind_index_key') ?: hash_hmac('sha256', 'intralink-nric-blind', (string) config('app.key'));

        // Staff Accounts (web guard)
        $intra = User::query()->updateOrCreate(
            ['email' => 'intra.admin@utn.test'],
            ['name' => 'Dr. Farhana Zainal', 'password' => $password, 'is_external' => false, 'status' => UserStatus::Active, 'email_verified_at' => now()]
        );
        $intra->syncRoles([UserRole::IntraAdmin->value]);

        $usvRazak = User::query()->updateOrCreate(
            ['email' => 'usv.razak@utn.test'],
            ['name' => 'Assoc. Prof. Ir. Razak Hamdan', 'password' => $password, 'is_external' => false, 'status' => UserStatus::Active, 'email_verified_at' => now()]
        );
        $usvRazak->syncRoles([UserRole::UniversitySupervisor->value]);

        $usvMei = User::query()->updateOrCreate(
            ['email' => 'usv.meiling@utn.test'],
            ['name' => 'Ts. Dr. Tan Mei Ling', 'password' => $password, 'is_external' => false, 'status' => UserStatus::Active, 'email_verified_at' => now()]
        );
        $usvMei->syncRoles([UserRole::UniversitySupervisor->value]);

        // Briefing session
        $briefing = BriefingSession::query()->updateOrCreate(
            ['semester_id' => $semester->id, 'event_name' => 'INTRA Pre-Placement Briefing #1 (2026-S2)'],
            [
                'scheduled_at' => now()->subDays(10),
                'end_at' => now()->subDays(10)->addHours(2),
                'venue_or_link' => 'Dewan Utama UTN / MS Teams Live',
                'coordinator_name' => 'Dr. Farhana Zainal',
                'created_by' => $intra->id,
                'is_active' => true,
            ]
        );

        $programmes = Programme::query()->pluck('id', 'code');
        $skills = Skill::query()->pluck('id', 'slug');

        // 4 showcase students + 18 additional synthetic students = 22 total
        $students = [
            ['Aiman Hakim bin Roslan', 'aiman.hakim@student.utn.test', 'UTN202300101', 'BSE', '030415-10-5123', 3.58, true, ['Selangor', 'Kuala Lumpur'], ['Cyberjaya', 'Petaling Jaya'], ['HYBRID', 'ON_SITE'], ['php', 'laravel', 'mysql', 'git', 'rest-api'], 'Backend web systems and cloud-native Laravel engineering.'],
            ['Nurul Izzah binti Kamarudin', 'nurul.izzah@student.utn.test', 'UTN202300102', 'BCT', '030822-14-6214', 3.42, true, ['Kuala Lumpur', 'Selangor'], ['Kuala Lumpur', 'Cyberjaya'], ['HYBRID', 'WFH'], ['network-security', 'siem', 'owasp', 'linux', 'cloud-security'], 'SOC operations, threat detection, and application security testing.'],
            ['Chong Wei Ming', 'chong.weiming@student.utn.test', 'UTN202300103', 'BEE', '031109-07-3341', 2.38, true, ['Penang', 'Selangor'], ['Bayan Lepas', 'Shah Alam'], ['ON_SITE'], ['plc-programming', 'pcb-design', 'embedded-c'], 'Industrial automation, PCB layout, and embedded controllers.'],
            ['Kavitha a/p Subramaniam', 'kavitha.subra@student.utn.test', 'UTN202300104', 'BAIT', '030601-08-7782', 3.65, false, ['Selangor', 'Penang'], ['Petaling Jaya', 'George Town'], ['HYBRID', 'WFH'], ['python', 'sql-analytics', 'power-bi', 'pandas', 'machine-learning'], 'Business intelligence dashboards and predictive analytics.'],
            ['Muhammad Danial bin Azhar', 'danial.azhar@student.utn.test', 'UTN202300105', 'BSE', '030214-01-4419', 3.21, true, ['Johor', 'Selangor'], ['Johor Bahru'], ['ON_SITE'], ['javascript', 'laravel', 'tailwind-css'], 'Full-stack web development.'],
            ['Lim Siew Ling', 'siewling.lim@student.utn.test', 'UTN202300106', 'BAIT', '030918-07-2290', 3.84, true, ['Penang'], ['Bayan Lepas'], ['HYBRID'], ['python', 'machine-learning', 'sql-analytics'], 'Data science and NLP pipelines.'],
            ['Arif Firdaus bin Mansor', 'arif.mansor@student.utn.test', 'UTN202300107', 'BCT', '030503-04-8821', 3.05, true, ['Melaka', 'Kuala Lumpur'], ['Melaka'], ['ON_SITE'], ['penetration-testing', 'linux', 'owasp'], 'Red-teaming and web penetration testing.'],
            ['Priya Nair', 'priya.nair@student.utn.test', 'UTN202300108', 'BSE', '030712-10-1922', 3.47, true, ['Selangor'], ['Cyberjaya'], ['HYBRID'], ['php', 'laravel', 'docker', 'rest-api'], 'Microservices and DevOps automation.'],
            ['Wan Amirul bin Wan Ismail', 'wan.amirul@student.utn.test', 'UTN202300109', 'BEE', '031029-11-5531', 2.91, true, ['Selangor', 'Perak'], ['Shah Alam'], ['ON_SITE'], ['scada', 'plc-programming', 'embedded-c'], 'Power systems and SCADA monitoring.'],
            ['Tan Jia Hui', 'jiahui.tan@student.utn.test', 'UTN202300110', 'BAIT', '030327-01-6642', 3.52, true, ['Johor', 'Kuala Lumpur'], ['Iskandar Puteri'], ['HYBRID'], ['power-bi', 'sql-analytics', 'python'], 'Analytics engineering and BI reporting.'],
            ['Siti Aishah binti Razali', 'aishah.razali@student.utn.test', 'UTN202300111', 'BCT', '031204-06-3108', 3.71, true, ['Kuala Lumpur'], ['Kuala Lumpur'], ['WFH', 'HYBRID'], ['iso-27001', 'siem', 'cloud-security'], 'GRC compliance and cloud security posture.'],
            ['Harith Iskandar bin Zulkifli', 'harith.zul@student.utn.test', 'UTN202300112', 'BSE', '030119-10-7215', 2.88, false, ['Selangor'], ['Subang Jaya'], ['ON_SITE'], ['javascript', 'mysql', 'git'], 'Frontend interfaces and REST integration.'],
            ['Wong Kah Seng', 'kahseng.wong@student.utn.test', 'UTN202300113', 'BEE', '030808-08-9143', 3.35, true, ['Perak', 'Penang'], ['Ipoh'], ['ON_SITE'], ['pcb-design', 'embedded-c'], 'Hardware prototyping and IoT nodes.'],
            ['Farah Nadia binti Hashim', 'farah.hashim@student.utn.test', 'UTN202300114', 'BAIT', '030405-05-4092', 3.92, true, ['Selangor', 'Kuala Lumpur'], ['Cyberjaya'], ['WFH', 'HYBRID'], ['python', 'pandas', 'machine-learning', 'sql-analytics'], 'Applied ML and forecasting models.'],
            ['Rohan a/l Krishnan', 'rohan.krishnan@student.utn.test', 'UTN202300115', 'BNS', '030630-10-5811', 2.74, true, ['Selangor'], ['Petaling Jaya'], ['ON_SITE'], ['tcp-ip-networking', 'cisco-routing-switching', 'firewall-administration', 'network-security', 'linux'], 'Enterprise networking and firewall hardening.'],
            ['Nur Ainina binti Yusof', 'ainina.yusof@student.utn.test', 'UTN202300116', 'BSE', '031121-02-8374', 3.16, true, ['Penang'], ['George Town'], ['HYBRID'], ['laravel', 'mysql', 'agile-scrum', 'technical-writing'], 'Quality assurance and Laravel apps.'],
            ['Goh Yi Xuan', 'yixuan.goh@student.utn.test', 'UTN202300117', 'BSE', '030202-07-1166', 3.63, true, ['Penang', 'Kuala Lumpur'], ['Bayan Lepas'], ['HYBRID'], ['php', 'javascript', 'docker', 'git'], 'Cloud software delivery and CI/CD.'],
            ['Imran Hakim bin Salleh', 'imran.salleh@student.utn.test', 'UTN202300118', 'BEE', '030905-04-6427', 3.11, true, ['Melaka'], ['Melaka'], ['ON_SITE'], ['plc-programming', 'scada'], 'Smart grid telemetry and substations.'],
            ['Mei Yan Liew', 'meiyan.liew@student.utn.test', 'UTN202300119', 'BAIT', '030717-14-3950', 3.29, false, ['Kuala Lumpur'], ['Kuala Lumpur'], ['HYBRID'], ['power-bi', 'sql-analytics', 'technical-writing'], 'Data visualization and stakeholder analytics.'],
            ['Zafri Naufal bin Ramli', 'zafri.ramli@student.utn.test', 'UTN202300120', 'BCT', '031011-01-2789', 3.09, true, ['Johor', 'Selangor'], ['Johor Bahru'], ['ON_SITE'], ['owasp', 'penetration-testing', 'siem'], 'Web application security reviews.'],
            ['Syafiqah binti Mohd Noor', 'syafiqah.noor@student.utn.test', 'UTN202300121', 'BNS', '030314-14-4512', 3.38, true, ['Kuala Lumpur', 'Selangor'], ['Kuala Lumpur', 'Petaling Jaya'], ['ON_SITE', 'HYBRID'], ['cisco-routing-switching', 'tcp-ip-networking', 'linux', 'network-security'], 'Enterprise LAN/WAN design, routing protocols, and NOC operations.'],
            ['Darren Lee Chee Wai', 'darren.lee@student.utn.test', 'UTN202300122', 'BNS', '030926-07-6129', 3.19, true, ['Selangor', 'Penang'], ['Cyberjaya', 'Bayan Lepas'], ['ON_SITE'], ['tcp-ip-networking', 'firewall-administration', 'embedded-c', 'linux'], 'Network infrastructure deployment, firewall policies, and IoT connectivity.'],
        ];

        foreach ($students as $i => [$name, $email, $idNo, $progCode, $nric, $cgpa, $attended, $states, $cities, $modes, $skillSlugs, $interests]) {
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'is_external' => false, 'status' => UserStatus::Active, 'email_verified_at' => now()]
            );
            $user->syncRoles([UserRole::Student->value]);

            $normalizedNric = preg_replace('/\D/', '', $nric);
            $profile = StudentProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'programme_id' => $programmes[$progCode],
                    'semester_id' => $semester->id,
                    'student_id_no' => $idNo,
                    'nric_encrypted' => $nric,
                    'nric_last4' => substr((string) $normalizedNric, -4),
                    'nric_blind_index' => hash_hmac('sha256', (string) $normalizedNric, $blindKey),
                    'cgpa' => $cgpa,
                    'phone' => sprintf('01%d-%07d', ($i % 9) + 1, 2345600 + $i),
                    'preferred_states' => $states,
                    'preferred_cities' => $cities,
                    'preferred_work_modes' => $modes,
                    'career_interests' => $interests,
                    'briefing_attended' => $attended,
                    'eligibility_override' => false,
                ]
            );

            $sync = [];
            foreach ($skillSlugs as $idx => $slug) {
                if (isset($skills[$slug])) {
                    $sync[$skills[$slug]] = [
                        'proficiency_level' => match ($idx) {
                            0 => ProficiencyLevel::Advanced->value,
                            1, 2 => ProficiencyLevel::Intermediate->value,
                            default => ProficiencyLevel::Beginner->value,
                        },
                    ];
                }
            }
            $profile->skills()->sync($sync);

            if ($attended) {
                BriefingAttendance::query()->firstOrCreate(
                    ['briefing_session_id' => $briefing->id, 'student_profile_id' => $profile->id],
                    ['status' => 'ATTEND', 'timed_in_at' => now()->subDays(10)->addMinutes($i), 'ip_address' => '127.0.0.1']
                );
            }
        }
    }
}
