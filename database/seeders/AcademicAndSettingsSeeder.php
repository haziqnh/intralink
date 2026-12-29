<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Skill;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AcademicAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $ici = Institute::query()->updateOrCreate(
            ['code' => 'ICI'],
            ['name' => 'Institute of Computing & Informatics', 'is_active' => true]
        );
        $iet = Institute::query()->updateOrCreate(
            ['code' => 'IET'],
            ['name' => 'Institute of Engineering Technology', 'is_active' => true]
        );
        $idds = Institute::query()->updateOrCreate(
            ['code' => 'IDDS'],
            ['name' => 'Institute of Data & Digital Systems', 'is_active' => true]
        );

        Programme::query()->updateOrCreate(
            ['code' => 'BSE'],
            ['institute_id' => $ici->id, 'name' => 'Bachelor of Science (Hons) in Software Engineering', 'default_duration_weeks' => 24, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BCY'],
            ['institute_id' => $ici->id, 'name' => 'Bachelor of Science (Hons) in Cybersecurity', 'default_duration_weeks' => 24, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BEE'],
            ['institute_id' => $iet->id, 'name' => 'Bachelor of Engineering (Hons) in Electrical & Electronics', 'default_duration_weeks' => 18, 'is_active' => true]
        );
        Programme::query()->updateOrCreate(
            ['code' => 'BDA'],
            ['institute_id' => $idds->id, 'name' => 'Bachelor of Science (Hons) in Data Analytics', 'default_duration_weeks' => 16, 'is_active' => true]
        );

        Semester::query()->updateOrCreate(
            ['code' => '2026-S2'],
            [
                'name' => 'Semester 2 2026/2027',
                'start_date' => now()->subWeeks(6)->toDateString(),
                'end_date' => now()->addWeeks(18)->toDateString(),
                'application_open_at' => now()->subDays(14),
                'application_close_at' => now()->addDays(45),
                'industrial_report_due_at' => now()->addWeeks(17),
                'eval1_open_at' => now()->subWeeks(2),
                'eval1_due_at' => now()->addWeeks(4),
                'eval2_open_at' => now()->addWeeks(12),
                'eval2_due_at' => now()->addWeeks(18),
                'max_active_applications' => 3,
                'min_cgpa' => 2.50,
                'default_duration_weeks' => 24,
                'is_active' => true,
            ]
        );

        $skills = [
            ['PHP', 'SOFTWARE'], ['Laravel', 'SOFTWARE'], ['MySQL', 'SOFTWARE'], ['JavaScript', 'SOFTWARE'],
            ['Tailwind CSS', 'SOFTWARE'], ['REST API', 'SOFTWARE'], ['Git', 'SOFTWARE'], ['Docker', 'CLOUD'],
            ['Python', 'DATA'], ['SQL Analytics', 'DATA'], ['Power BI', 'DATA'], ['Machine Learning', 'DATA'],
            ['Pandas', 'DATA'], ['Network Security', 'CYBERSECURITY'], ['SIEM', 'CYBERSECURITY'],
            ['Penetration Testing', 'CYBERSECURITY'], ['ISO 27001', 'CYBERSECURITY'], ['OWASP', 'CYBERSECURITY'],
            ['PLC Programming', 'ELECTRICAL'], ['PCB Design', 'ELECTRICAL'], ['Embedded C', 'ELECTRICAL'],
            ['SCADA', 'ELECTRICAL'], ['Linux', 'CLOUD'], ['Cloud Security', 'CLOUD'], ['Agile Scrum', 'SOFT_SKILL'],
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
