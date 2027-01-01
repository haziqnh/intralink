<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AllowanceFrequency;
use App\Enums\ContactCategory;
use App\Enums\MfaDriver;
use App\Enums\OpeningStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\InternshipOpening;
use App\Models\MfaDevice;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCompaniesAndOpeningsSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::query()->where('code', '2026-S2')->firstOrFail();
        $admin = User::query()->where('email', 'intra.admin@utn.test')->firstOrFail();
        $programmes = Programme::query()->pluck('id', 'code');
        $skills = Skill::query()->pluck('id', 'slug');

        // 15 VERIFIED companies WITH 27 OPEN openings
        $verifiedWithOpenings = [
            ['Nusantara Cloud Systems Sdn. Bhd.', '201901012345 (1321673-X)', 'Cloud & Enterprise Software', 'Cyberjaya', 'Selangor', '63000', WorkMode::Hybrid, 2.75, 'nadia.hr@nusantaracloud.test', 'Puan Nadia Salleh', 'daniel.csv@nusantaracloud.test', 'Daniel Tan Wei Jian', ['BSE', 'BCT'], ['php', 'laravel', 'mysql', 'docker'], [
                ['Backend Software Engineering Intern (Laravel/PHP)', 'Build REST APIs, database migrations, and Pest tests.', 2.80, 1200, WorkMode::Hybrid, 3, ['BSE'], ['laravel', 'php', 'mysql']],
                ['Cloud Platform & Security Intern', 'Assist DevSecOps pipelines, Linux hardening, and SIEM alerts.', 3.00, 1300, WorkMode::Hybrid, 2, ['BCT', 'BSE'], ['linux', 'docker', 'cloud-security']],
            ]],
            ['Sinar CyberDefense Sdn. Bhd.', '202001023456 (1379812-K)', 'Cybersecurity Operations & SOC', 'Kuala Lumpur', 'Kuala Lumpur', '50450', WorkMode::Hybrid, 3.00, 'hafiz.hr@sinarcyber.test', 'Encik Hafizuddin Omar', 'rizal.csv@sinarcyber.test', 'Rizal Hakim', ['BCT', 'BNS'], ['network-security', 'siem', 'owasp'], [
                ['Junior SOC Analyst Intern', 'Monitor SIEM alerts, triage incidents, and write reports.', 2.80, 1350, WorkMode::Hybrid, 2, ['BCT', 'BNS'], ['siem', 'network-security', 'linux']],
                ['AppSec & Penetration Testing Intern', 'Support OWASP web assessments and remediation verification.', 3.20, 1500, WorkMode::OnSite, 2, ['BCT'], ['owasp', 'penetration-testing']],
            ]],
            ['Mutiara Semiconductor Tech Sdn. Bhd.', '201501034567 (1149921-T)', 'Semiconductor & Electronics Manufacturing', 'Bayan Lepas', 'Penang', '11900', WorkMode::OnSite, 2.75, 'hr@mutiaratech.test', 'Ms. Evelyn Lim', 'eng.csv@mutiaratech.test', 'Ir. Chew Boon Hock', ['BEE'], ['pcb-design', 'embedded-c', 'plc-programming'], [
                ['Embedded Systems Intern', 'Firmware testing and C debugging for microcontrollers.', 2.80, 1250, WorkMode::OnSite, 3, ['BEE'], ['embedded-c', 'pcb-design']],
                ['Automation & PLC Engineering Intern', 'Support factory line PLC calibration and SCADA logs.', 2.50, 1100, WorkMode::OnSite, 2, ['BEE'], ['plc-programming', 'scada']],
            ]],
            ['Awan Data Studio Sdn. Bhd.', '202101045678 (1425511-M)', 'Data Engineering & BI Analytics', 'Petaling Jaya', 'Selangor', '47301', WorkMode::Hybrid, 3.00, 'hr@awandata.test', 'Puan Salma Idris', 'lead@awandata.test', 'Dr. Kenneth Ng', ['BAIT', 'BSE'], ['python', 'sql-analytics', 'power-bi'], [
                ['Data Analytics & BI Intern', 'Design executive Power BI dashboards and SQL ETL jobs.', 3.00, 1200, WorkMode::Hybrid, 2, ['BAIT'], ['power-bi', 'sql-analytics', 'python']],
                ['Applied Machine Learning Intern', 'Train and evaluate tabular forecasting models with Pandas.', 3.30, 1500, WorkMode::Wfh, 1, ['BAIT'], ['python', 'pandas', 'machine-learning']],
            ]],
            ['Selatan Smart Mobility Sdn. Bhd.', '201801056789 (1298734-V)', 'Mobility & Fleet IoT Platforms', 'Johor Bahru', 'Johor', '80000', WorkMode::OnSite, 2.60, 'hr@selatanmobility.test', 'Encik Faizal Noor', 'csv@selatanmobility.test', 'Ahmad Syakir', ['BSE', 'BEE', 'BNS'], ['javascript', 'rest-api', 'embedded-c'], [
                ['Full-Stack Web Intern', 'Develop fleet portal screens and API integrations.', 2.60, 1000, WorkMode::OnSite, 2, ['BSE'], ['javascript', 'rest-api', 'git']],
                ['IoT Telemetry Intern', 'Validate vehicle sensor payloads and firmware OTA.', 2.70, 1050, WorkMode::OnSite, 2, ['BEE', 'BNS'], ['embedded-c', 'linux']],
            ]],
            ['Teras Digital Solutions Sdn. Bhd.', '201701067890 (1245610-P)', 'GovTech & Enterprise Portals', 'Shah Alam', 'Selangor', '40150', WorkMode::Hybrid, 2.50, 'hr@terasdigital.test', 'Puan Noraini Aziz', 'csv@terasdigital.test', 'Haziq Ramlee', ['BSE'], ['php', 'laravel', 'mysql'], [
                ['PHP / Laravel Developer Intern', 'Maintain workflow modules and automated tests.', 2.50, 950, WorkMode::Hybrid, 2, ['BSE'], ['php', 'laravel', 'mysql']],
            ]],
            ['Bayu Fintech Ventures Sdn. Bhd.', '202201078901 (1471204-D)', 'Digital Payments & FinTech', 'Kuala Lumpur', 'Kuala Lumpur', '59200', WorkMode::Hybrid, 3.10, 'hr@bayufintech.test', 'Ms. Melissa Koh', 'csv@bayufintech.test', 'Arjun Menon', ['BSE', 'BCT', 'BAIT'], ['rest-api', 'iso-27001', 'sql-analytics'], [
                ['Payment API Software Intern', 'Build webhook retry queues and integration specs.', 3.10, 1600, WorkMode::Hybrid, 2, ['BSE'], ['rest-api', 'php', 'git']],
                ['Compliance & InfoSec Intern', 'Assist ISO 27001 evidence checks and access audits.', 3.00, 1400, WorkMode::Hybrid, 1, ['BCT'], ['iso-27001', 'cloud-security']],
            ]],
            ['Meridian Grid Engineering Sdn. Bhd.', '201601089012 (1192340-W)', 'Power Distribution & SCADA', 'Ipoh', 'Perak', '30000', WorkMode::OnSite, 2.50, 'hr@meridiangrid.test', 'Encik Shamsul Bahri', 'csv@meridiangrid.test', 'Ir. Vijay Kumar', ['BEE'], ['scada', 'plc-programming'], [
                ['Electrical Protection & SCADA Intern', 'Assist substation telemetry tests and diagrams.', 2.50, 900, WorkMode::OnSite, 2, ['BEE'], ['scada', 'plc-programming']],
            ]],
            ['Kencana AI Labs Sdn. Bhd.', '202301090123 (1512389-H)', 'AI Software & NLP Consulting', 'Cyberjaya', 'Selangor', '63000', WorkMode::Wfh, 3.20, 'hr@kencanaai.test', 'Ms. Amanda Yap', 'csv@kencanaai.test', 'Dr. Zulfiqar Ali', ['BAIT', 'BSE'], ['python', 'machine-learning', 'docker'], [
                ['NLP & Data Pipeline Intern', 'Prepare curated evaluation datasets and embeddings.', 3.20, 1500, WorkMode::Wfh, 2, ['BAIT', 'BSE'], ['python', 'machine-learning', 'pandas']],
                ['QA Automation & API Intern', 'Build regression test suites for FastAPI and Laravel services.', 2.80, 1100, WorkMode::Wfh, 2, ['BSE'], ['git', 'rest-api', 'python']],
            ]],
            ['Pantai Commerce Tech Sdn. Bhd.', '201901011223 (1339981-A)', 'E-Commerce & Retail Tech', 'George Town', 'Penang', '10200', WorkMode::Hybrid, 2.65, 'hr@pantaicommerce.test', 'Ms. Rachel Ooi', 'csv@pantaicommerce.test', 'Jason Lee', ['BSE', 'BAIT'], ['javascript', 'tailwind-css', 'sql-analytics'], [
                ['Frontend UI Engineering Intern', 'Build responsive Tailwind storefronts and checkout UI.', 2.65, 1150, WorkMode::Hybrid, 2, ['BSE'], ['javascript', 'tailwind-css']],
                ['E-Commerce Analytics Intern', 'Track funnel conversion cohorts and retention KPIs.', 2.75, 1100, WorkMode::Hybrid, 1, ['BAIT'], ['sql-analytics', 'power-bi']],
            ]],
            ['Seri Shield Consultancy Sdn. Bhd.', '202001022334 (1388122-K)', 'Governance, Risk & Cyber Audit', 'Subang Jaya', 'Selangor', '47500', WorkMode::Hybrid, 2.80, 'hr@serishield.test', 'Puan Haslinda Omar', 'csv@serishield.test', 'Nizam Abdullah', ['BCT'], ['iso-27001', 'owasp', 'technical-writing'], [
                ['Cyber Governance & Risk Intern', 'Prepare PDPA 2024 gap checklists and policy drafts.', 2.80, 1200, WorkMode::Hybrid, 2, ['BCT'], ['iso-27001', 'technical-writing']],
            ]],
            ['Wawasan HealthTech Sdn. Bhd.', '202101033445 (1439001-U)', 'Digital Health & Clinic Systems', 'Kuala Lumpur', 'Kuala Lumpur', '50000', WorkMode::OnSite, 2.70, 'hr@wawasanhealth.test', 'Dr. Sheila Devi', 'csv@wawasanhealth.test', 'Fikri Hakim', ['BSE', 'BAIT'], ['laravel', 'mysql', 'power-bi'], [
                ['Clinic Portal Laravel Intern', 'Build appointment reminders and reporting modules.', 2.70, 1200, WorkMode::OnSite, 2, ['BSE'], ['laravel', 'mysql', 'php']],
                ['Health Operations Data Intern', 'Create anonymised throughput dashboards.', 2.80, 1100, WorkMode::Hybrid, 1, ['BAIT'], ['power-bi', 'sql-analytics']],
            ]],
            ['Lestari Energy Systems Sdn. Bhd.', '201801044556 (1289451-T)', 'Solar PV & Renewable Engineering', 'Melaka', 'Melaka', '75450', WorkMode::OnSite, 2.50, 'hr@lestarienergy.test', 'Encik Azman Lateh', 'csv@lestarienergy.test', 'Suresh Rao', ['BEE'], ['pcb-design', 'scada'], [
                ['Solar Inverter & Monitoring Intern', 'Test inverter logs and site commissioning checklists.', 2.50, 950, WorkMode::OnSite, 2, ['BEE'], ['scada', 'pcb-design']],
                ['Energy Telemetry Intern', 'Maintain monitoring dashboards for PV farms.', 2.60, 1000, WorkMode::Hybrid, 1, ['BEE', 'BAIT'], ['python', 'scada']],
            ]],
            ['Indera Logistics Systems Sdn. Bhd.', '201701055667 (1256789-M)', 'Supply Chain & WMS Software', 'Iskandar Puteri', 'Johor', '79100', WorkMode::OnSite, 2.55, 'hr@inderalogistics.test', 'Encik Ridzuan Malek', 'csv@inderalogistics.test', 'Calvin Teoh', ['BSE', 'BAIT'], ['mysql', 'rest-api', 'sql-analytics'], [
                ['WMS Backend Intern', 'Develop barcode scan APIs and shipment reports.', 2.55, 1050, WorkMode::OnSite, 2, ['BSE'], ['mysql', 'rest-api', 'php']],
                ['Supply Chain Analytics Intern', 'Analyse route delays and warehouse SLAs.', 2.70, 1050, WorkMode::Hybrid, 1, ['BAIT'], ['sql-analytics', 'pandas']],
            ]],
            ['Citra Secure Networks Sdn. Bhd.', '202201066778 (1462003-P)', 'Managed Network & Firewall Services', 'Petaling Jaya', 'Selangor', '46050', WorkMode::OnSite, 2.60, 'hr@citrasecure.test', 'Ms. Fiona Chin', 'csv@citrasecure.test', 'Kamal Ariffin', ['BCT', 'BNS'], ['network-security', 'tcp-ip-networking', 'firewall-administration', 'linux', 'cloud-security'], [
                ['Network Security Engineering Intern', 'Configure lab VLANs, VPN tunnels, and firewall rules.', 2.60, 1200, WorkMode::OnSite, 2, ['BCT', 'BNS'], ['network-security', 'tcp-ip-networking', 'firewall-administration', 'linux']],
                ['Network Infrastructure & Routing Intern', 'Assist enterprise switching, Cisco router configs, and LAN/WAN monitoring.', 2.60, 1200, WorkMode::OnSite, 2, ['BNS'], ['cisco-routing-switching', 'tcp-ip-networking', 'linux']],
            ]],
        ];

        $openingCount = 0;
        foreach ($verifiedWithOpenings as $row) {
            [$name, $ssm, $nature, $city, $state, $postcode, $mode, $minCgpa, $hrEmail, $hrName, $csvEmail, $csvName, $progCodes, $skillSlugs, $openings] = $row;

            $company = Company::query()->updateOrCreate(
                ['ssm_number' => $ssm],
                [
                    'name' => $name,
                    'nature_of_business' => $nature,
                    'address_line_1' => 'Level 5, Menara Teknologi, Jalan Utama',
                    'city' => $city,
                    'state' => $state,
                    'postcode' => $postcode,
                    'office_tel' => '03-88001000',
                    'email' => $hrEmail,
                    'default_work_mode' => $mode,
                    'default_min_cgpa' => $minCgpa,
                    'profile_summary' => "{$nature} company based in {$city}, {$state}.",
                    'verification_status' => VerificationStatus::Verified,
                    'verified_by' => $admin->id,
                    'verified_at' => now()->subDays(30),
                ]
            );

            $company->fallbackProgrammes()->sync(collect($progCodes)->map(fn ($c) => $programmes[$c])->all());
            $company->fallbackSkills()->sync(collect($skillSlugs)->map(fn ($s) => $skills[$s] ?? null)->filter()->all());

            $this->seedVerifiedExternalContact($company, $hrEmail, $hrName, 'HR Manager', ContactCategory::Hr, UserRole::CompanyHr, $admin);
            $this->seedVerifiedExternalContact($company, $csvEmail, $csvName, 'Senior Technical Lead', ContactCategory::Training, UserRole::CompanySupervisor, $admin);

            foreach ($openings as [$title, $desc, $oMinCgpa, $allowance, $oMode, $quota, $oProgs, $oSkills]) {
                $opening = InternshipOpening::query()->updateOrCreate(
                    ['company_id' => $company->id, 'semester_id' => $semester->id, 'title' => $title],
                    [
                        'description' => $desc,
                        'min_cgpa' => $oMinCgpa,
                        'allowance_myr' => $allowance,
                        'allowance_frequency' => AllowanceFrequency::Monthly,
                        'accommodation_provided' => false,
                        'facilities_provided' => true,
                        'work_mode' => $oMode,
                        'city' => $city,
                        'state' => $state,
                        'postcode' => $postcode,
                        'quota_total' => $quota,
                        'quota_filled' => 0,
                        'status' => OpeningStatus::Open,
                    ]
                );
                $opening->programmes()->sync(collect($oProgs)->map(fn ($c) => $programmes[$c])->all());
                $skillSync = [];
                foreach ($oSkills as $sIdx => $slug) {
                    if (isset($skills[$slug])) {
                        $skillSync[$skills[$slug]] = ['is_required' => $sIdx < 2];
                    }
                }
                $opening->skills()->sync($skillSync);
                $openingCount++;
            }
        }

        // 2 VERIFIED companies with ZERO openings (for Phase 4 company-level fallback matching)
        $fallbackCompanies = [
            ['Perdana Microgrid Systems Sdn. Bhd.', '202001099001 (1390001-X)', 'Smart Grid & Renewable Automation', 'Melaka', 'Melaka', '75450', WorkMode::OnSite, 'hr@perdanamicrogrid.test', 'Encik Khairul Anuar', ['BEE'], ['plc-programming', 'scada', 'embedded-c']],
            ['Bintang Analytics Lab Sdn. Bhd.', '202101099002 (1440002-K)', 'Applied Data Science & BI', 'George Town', 'Penang', '10200', WorkMode::Hybrid, 'hr@bintanganalytics.test', 'Ms. Grace Tan', ['BAIT', 'BSE'], ['python', 'power-bi', 'sql-analytics']],
        ];

        foreach ($fallbackCompanies as [$name, $ssm, $nature, $city, $state, $postcode, $mode, $hrEmail, $hrName, $progCodes, $skillSlugs]) {
            $company = Company::query()->updateOrCreate(
                ['ssm_number' => $ssm],
                [
                    'name' => $name,
                    'nature_of_business' => $nature,
                    'address_line_1' => 'No. 18, Jalan Inovasi 2',
                    'city' => $city,
                    'state' => $state,
                    'postcode' => $postcode,
                    'office_tel' => '06-2880100',
                    'email' => $hrEmail,
                    'default_work_mode' => $mode,
                    'default_min_cgpa' => 2.60,
                    'profile_summary' => "Verified partner with no active seasonal opening yet — accepts general {$nature} applications.",
                    'verification_status' => VerificationStatus::Verified,
                    'verified_by' => $admin->id,
                    'verified_at' => now()->subDays(20),
                ]
            );
            $company->fallbackProgrammes()->sync(collect($progCodes)->map(fn ($c) => $programmes[$c])->all());
            $company->fallbackSkills()->sync(collect($skillSlugs)->map(fn ($s) => $skills[$s] ?? null)->filter()->all());
            $this->seedVerifiedExternalContact($company, $hrEmail, $hrName, 'HR Executive', ContactCategory::Hr, UserRole::CompanyHr, $admin);
        }

        // 1 PENDING Student Company Request: Cahaya Robotics Sdn. Bhd.
        $chong = StudentProfile::query()->where('student_id_no', 'UTN202300103')->first();
        $pendingCompany = Company::query()->updateOrCreate(
            ['ssm_number' => '202401088777 (1558777-A)'],
            [
                'name' => 'Cahaya Robotics Sdn. Bhd.',
                'nature_of_business' => 'Autonomous Robotics & Mechatronics',
                'address_line_1' => 'Unit 12, Shah Alam Industrial Park',
                'city' => 'Shah Alam',
                'state' => 'Selangor',
                'postcode' => '40400',
                'office_tel' => '03-55119900',
                'email' => 'hello@cahayarobotics.test',
                'default_work_mode' => WorkMode::OnSite,
                'verification_status' => VerificationStatus::Pending,
                'requested_by_student_id' => $chong?->id,
            ]
        );
        CompanyContact::query()->updateOrCreate(
            ['company_id' => $pendingCompany->id, 'email' => 'hr@cahayarobotics.test'],
            [
                'category' => ContactCategory::Hr,
                'name' => 'Encik Zulkifli Ahmad',
                'job_title' => 'Operations & HR Lead',
                'phone' => '012-7788990',
                'is_active' => false,
                'verification_status' => VerificationStatus::Pending,
                'requested_by_user_id' => $chong?->user_id,
            ]
        );

        // 1 PENDING Unverified Contact Person on Nusantara Cloud Systems
        $nusantara = Company::query()->where('ssm_number', '201901012345 (1321673-X)')->firstOrFail();
        CompanyContact::query()->updateOrCreate(
            ['company_id' => $nusantara->id, 'email' => 'mariam.newcsv@nusantaracloud.test'],
            [
                'category' => ContactCategory::Training,
                'name' => 'Siti Mariam Yusof',
                'job_title' => 'Engineering Team Lead',
                'phone' => '013-9988771',
                'is_active' => false,
                'verification_status' => VerificationStatus::Pending,
            ]
        );
    }

    private function seedVerifiedExternalContact(
        Company $company,
        string $email,
        string $name,
        string $jobTitle,
        ContactCategory $category,
        UserRole $role,
        User $admin
    ): CompanyContact {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => null, // Zero-Trust external invariant: NO static password
                'is_external' => true,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ]
        );
        $user->syncRoles([$role->value]);

        MfaDevice::query()->firstOrCreate(
            ['user_id' => $user->id, 'driver' => MfaDriver::EmailOtp->value],
            ['label' => 'Verified Corporate Email', 'is_primary' => true, 'confirmed_at' => now()]
        );

        return CompanyContact::query()->updateOrCreate(
            ['company_id' => $company->id, 'email' => $email],
            [
                'user_id' => $user->id,
                'category' => $category,
                'name' => $name,
                'job_title' => $jobTitle,
                'phone' => '012-3000100',
                'is_active' => true,
                'verification_status' => VerificationStatus::Verified,
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(25),
            ]
        );
    }
}
