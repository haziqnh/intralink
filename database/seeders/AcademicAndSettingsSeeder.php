<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Skill;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AcademicAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $miit = Institute::query()->updateOrCreate(
            ['code' => 'MIIT'],
            ['name' => 'Malaysian Institute of Information Technology', 'is_active' => true]
        );
        $bmi = Institute::query()->updateOrCreate(
            ['code' => 'BMI'],
            ['name' => 'British Malaysian Institute', 'is_active' => true]
        );

        Programme::query()->updateOrCreate(
            ['code' => 'BSE'],
            ['institute_id' => $miit->id, 'name' => 'Bachelor of Software Engineering with Honours', 'default_duration_weeks' => 18, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BCT'],
            ['institute_id' => $miit->id, 'name' => 'Bachelor of Cybersecurity Technology with Honours', 'default_duration_weeks' => 18, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BEE'],
            ['institute_id' => $bmi->id, 'name' => 'Bachelor of Electrical Engineering with Honours', 'default_duration_weeks' => 18, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BAIT'],
            ['institute_id' => $miit->id, 'name' => 'Bachelor of Artificial Intelligence Technology with Honours', 'default_duration_weeks' => 18, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BNS'],
            ['institute_id' => $miit->id, 'name' => 'Bachelor of Computer Engineering Technology (Networking Systems) with Honours', 'default_duration_weeks' => 24, 'is_active' => true]
        );

        $tz = (string) config('intralink.display_timezone', 'Asia/Kuala_Lumpur');
        $semesterStart = Carbon::create(2026, 12, 28, 0, 0, 0, $tz);
        $semesterEnd = $semesterStart->copy()->addWeeks(17)->addDays(4);

        Semester::query()->updateOrCreate(
            ['code' => '2026-S2'],
            [
                'name' => 'Semester 2 2026/2027',
                'start_date' => $semesterStart->toDateString(),
                'end_date' => $semesterEnd->toDateString(),
                'application_open_at' => $semesterStart->copy()->subMonth()->startOfDay(),
                'application_close_at' => $semesterStart->copy()->addMonth()->endOfDay(),
                'industrial_report_due_at' => $semesterEnd->copy()->addWeek()->endOfDay(),
                'eval1_open_at' => $semesterStart->copy()->addWeeks(7)->startOfDay(),
                'eval1_due_at' => $semesterEnd->copy()->endOfDay(),
                'eval2_open_at' => $semesterStart->copy()->addWeeks(14)->startOfDay(),
                'eval2_due_at' => $semesterEnd->copy()->endOfDay(),
                'max_active_applications' => 100,
                'min_cgpa' => 2.50,
                'default_duration_weeks' => 18,
                'is_active' => true,
            ]
        );

        $skills = [
            ['PHP', 'SOFTWARE'],
            ['Laravel', 'SOFTWARE'],
            ['MySQL', 'SOFTWARE'],
            ['JavaScript', 'SOFTWARE'],
            ['Tailwind CSS', 'SOFTWARE'],
            ['REST API', 'SOFTWARE'],
            ['Git', 'SOFTWARE'],
            ['Docker', 'CLOUD'],
            ['Python', 'DATA'],
            ['SQL Analytics', 'DATA'],
            ['Power BI', 'DATA'],
            ['Machine Learning', 'DATA'],
            ['Pandas', 'DATA'],
            ['Network Security', 'CYBERSECURITY'],
            ['SIEM', 'CYBERSECURITY'],
            ['Penetration Testing', 'CYBERSECURITY'],
            ['ISO 27001', 'CYBERSECURITY'],
            ['OWASP', 'CYBERSECURITY'],
            ['Cisco Routing & Switching', 'NETWORKING'],
            ['TCP/IP Networking', 'NETWORKING'],
            ['Firewall Administration', 'NETWORKING'],
            ['PLC Programming', 'ELECTRICAL'],
            ['PCB Design', 'ELECTRICAL'],
            ['Embedded C', 'ELECTRICAL'],
            ['SCADA', 'ELECTRICAL'],
            ['Linux', 'CLOUD'],
            ['Cloud Security', 'CLOUD'],
            ['Agile Scrum', 'SOFT_SKILL'],
            ['Technical Writing', 'SOFT_SKILL'],
        ];

        foreach ($skills as [$name, $category]) {
            Skill::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'category' => $category]
            );
        }

        SystemSetting::query()->updateOrCreate(
            ['setting_key' => 'applications.pic_notify_policy'],
            [
                'setting_group' => 'applications',
                'value' => config('intralink.defaults.pic_notify_policy', [
                    'cooldown_hours' => 24,
                    'max_reminders' => 3,
                ]),
                'description' => 'Cooldown duration (hours) and maximum reminder cap for Student "Notify PIC" emails.',
            ]
        );
    }
}
