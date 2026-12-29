<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\VerificationStatus;
use App\Models\AlumniPlacement;
use App\Models\Company;
use App\Models\Programme;
use Illuminate\Database\Seeder;

class AlumniPlacementsSeeder extends Seeder
{
    public function run(): void
    {
        $companies = Company::query()
            ->where('verification_status', VerificationStatus::Verified->value)
            ->orderBy('id')
            ->get();
        $programmes = Programme::query()->pluck('id', 'code')->all();
        $cohorts = ['2024-S2', '2025-S1', '2025-S2'];

        // Exactly 48 anonymised historical alumni placements (zero PII)
        for ($i = 1; $i <= 48; $i++) {
            $company = $companies[($i - 1) % $companies->count()];
            $cohort = $cohorts[($i - 1) % count($cohorts)];
            $progCodes = array_keys($programmes);
            $progId = $company->fallbackProgrammes()->value('programmes.id') ?? $programmes[$progCodes[$i % count($progCodes)]];
            $completed = ($i % 16) !== 0;

            AlumniPlacement::query()->updateOrCreate(
                ['anonymised_ref' => sprintf('ALM-%s-%04d', str_replace('-', '', $cohort), $i)],
                [
                    'company_id' => $company->id,
                    'programme_id' => $progId,
                    'cohort_code' => $cohort,
                    'completion_status' => $completed ? 'COMPLETED' : 'TERMINATED',
                    'final_mark' => $completed ? round(70 + (($i * 7) % 24) + (($i % 5) * 0.4), 2) : 48.00,
                    'alumni_rating' => $completed ? round(3.6 + (($i % 14) * 0.1), 1) : 2.5,
                    'converted_to_fulltime' => $completed && ($i % 3 === 0),
                    'remarks_summary' => $completed
                        ? 'De-identified historical placement completed successfully with positive supervisor feedback.'
                        : 'De-identified early termination record.',
                ]
            );
        }
    }
}
