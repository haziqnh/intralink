<?php

declare(strict_types=1);

namespace App\Services\Recommender;

use App\Enums\OpeningStatus;
use App\Enums\RecommendationTargetType;
use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\InternshipOpening;
use App\Models\RecommendationCache;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;

class RecommendationCacheService
{
    public function __construct(
        private readonly FitScoreCalculator $calculator,
        private readonly ExplanationBuilder $explainer,
    ) {}

    /**
     * Returns ranked recommendations for a student across all OPEN openings
     * PLUS verified companies with zero openings (COMPANY_FALLBACK).
     * Recomputes only stale or missing rows based on SHA-256 fingerprints.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getRankedForStudent(StudentProfile $student): Collection
    {
        $student->loadMissing(['programme.institute', 'semester', 'skills']);
        $weights = $this->currentWeights();

        $studentData = $this->buildStudentData($student);
        $profileFingerprint = $this->profileFingerprint($studentData);

        $targets = $this->loadCandidateTargets($student->semester_id, (float) $student->semester->min_cgpa);
        $existingCaches = RecommendationCache::query()
            ->where('student_profile_id', $student->id)
            ->get()
            ->keyBy(fn (RecommendationCache $r): string => $r->target_type->value.':'.$r->target_id);

        $validKeys = [];
        $ranked = [];

        foreach ($targets as $target) {
            $key = $target['target_type'].':'.$target['target_id'];
            $validKeys[] = $key;
            $targetFingerprint = $this->targetFingerprint($target, $weights);

            /** @var RecommendationCache|null $cached */
            $cached = $existingCaches->get($key);

            if ($cached
                && $cached->profile_fingerprint === $profileFingerprint
                && $cached->target_fingerprint === $targetFingerprint
                && $cached->expires_at->isFuture()
            ) {
                $ranked[] = $this->formatItem($target, $cached);

                continue;
            }

            $calc = $this->calculator->calculate($studentData, $target, $weights);
            $explanations = $this->explainer->build($studentData, $target, $calc);

            $row = RecommendationCache::query()->updateOrCreate(
                [
                    'student_profile_id' => $student->id,
                    'target_type' => $target['target_type'],
                    'target_id' => $target['target_id'],
                ],
                [
                    'company_id' => $target['company_id'],
                    'fit_score' => $calc['fit_score'],
                    'sub_scores' => $calc['sub_scores'],
                    'hard_constraints' => $calc['hard_constraints'],
                    'explanations' => $explanations,
                    'profile_fingerprint' => $profileFingerprint,
                    'target_fingerprint' => $targetFingerprint,
                    'computed_at' => now(),
                    'expires_at' => now()->addHours(6),
                ]
            );

            $ranked[] = $this->formatItem($target, $row);
        }

        // Remove stale targets no longer open/verified
        foreach ($existingCaches as $key => $stale) {
            if (! in_array($key, $validKeys, true)) {
                $stale->delete();
            }
        }

        usort($ranked, static fn (array $a, array $b): int => $b['fit_score'] <=> $a['fit_score']);

        return collect($ranked);
    }

    /**
     * @return array<string, int|float>
     */
    public function currentWeights(): array
    {
        $weights = SystemSetting::getValue('recommender.weights', config('intralink.defaults.recommender_weights'));

        return is_array($weights) ? $weights : config('intralink.defaults.recommender_weights');
    }

    public static function invalidateForStudent(int $studentProfileId): void
    {
        RecommendationCache::query()->where('student_profile_id', $studentProfileId)->delete();
    }

    public static function invalidateForCompany(int $companyId): void
    {
        RecommendationCache::query()->where('company_id', $companyId)->delete();
    }

    public static function invalidateAll(): void
    {
        RecommendationCache::query()->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStudentData(StudentProfile $student): array
    {
        $skills = [];
        foreach ($student->skills as $skill) {
            $skills[$skill->id] = (string) ($skill->pivot->proficiency_level ?? 'INTERMEDIATE');
        }
        ksort($skills);

        return [
            'id' => $student->id,
            'programme_id' => $student->programme_id,
            'programme_name' => $student->programme->name,
            'institute_id' => $student->programme->institute_id,
            'cgpa' => (float) $student->cgpa,
            'briefing_attended' => (bool) $student->briefing_attended,
            'eligibility_override' => (bool) $student->eligibility_override,
            'skills' => $skills,
            'preferred_states' => $student->preferred_states ?? [],
            'preferred_cities' => $student->preferred_cities ?? [],
            'preferred_work_modes' => $student->preferred_work_modes ?? [],
            'embedding' => $student->profile_embedding,
            'embedding_model' => $student->embedding_model,
            'embedding_updated_at' => $student->embedding_updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadCandidateTargets(int $semesterId, float $semesterMinCgpa): array
    {
        $targets = [];

        $openings = InternshipOpening::query()
            ->with(['company.alumniPlacements', 'programmes', 'skills'])
            ->where('semester_id', $semesterId)
            ->where('status', OpeningStatus::Open->value)
            ->whereColumn('quota_filled', '<', 'quota_total')
            ->whereHas('company', fn ($q) => $q->where('verification_status', VerificationStatus::Verified->value))
            ->get();

        $companyIdsWithOpenings = [];

        foreach ($openings as $opening) {
            $companyIdsWithOpenings[] = $opening->company_id;
            $skills = [];
            foreach ($opening->skills as $skill) {
                $skills[$skill->id] = [
                    'name' => $skill->name,
                    'is_required' => (bool) ($skill->pivot->is_required ?? true),
                ];
            }

            $targets[] = [
                'target_type' => RecommendationTargetType::Opening->value,
                'target_id' => $opening->id,
                'company_id' => $opening->company_id,
                'company_name' => $opening->company->name,
                'title' => $opening->title,
                'description' => $opening->description,
                'allowance_myr' => $opening->allowance_myr !== null ? (float) $opening->allowance_myr : null,
                'min_cgpa' => (float) $opening->min_cgpa,
                'work_mode' => $opening->work_mode->value,
                'city' => $opening->city,
                'state' => $opening->state,
                'quota_remaining' => max(0, $opening->quota_total - $opening->quota_filled),
                'programme_ids' => $opening->programmes->pluck('id')->all(),
                'programme_names' => $opening->programmes->pluck('name')->all(),
                'institute_ids' => $opening->programmes->pluck('institute_id')->unique()->values()->all(),
                'skills' => $skills,
                'embedding' => $opening->requirements_embedding,
                'embedding_model' => $opening->embedding_model,
                'alumni' => $this->mapAlumni($opening->company),
                'updated_at' => $opening->updated_at?->toIso8601String().'|'.$opening->company->updated_at?->toIso8601String(),
            ];
        }

        // Automatic company-level fallback for verified companies with ZERO open listings
        $fallbackCompanies = Company::query()
            ->with(['fallbackProgrammes', 'fallbackSkills', 'alumniPlacements'])
            ->where('verification_status', VerificationStatus::Verified->value)
            ->when($companyIdsWithOpenings !== [], fn ($q) => $q->whereNotIn('id', array_unique($companyIdsWithOpenings)))
            ->get();

        foreach ($fallbackCompanies as $company) {
            $skills = [];
            foreach ($company->fallbackSkills as $skill) {
                $skills[$skill->id] = [
                    'name' => $skill->name,
                    'is_required' => false, // Fallback skills carry weight r_s = 1.0
                ];
            }

            $targets[] = [
                'target_type' => RecommendationTargetType::CompanyFallback->value,
                'target_id' => $company->id,
                'company_id' => $company->id,
                'company_name' => $company->name,
                'title' => 'General Internship Profile',
                'description' => (string) ($company->profile_summary ?? $company->nature_of_business),
                'allowance_myr' => null,
                'min_cgpa' => (float) ($company->default_min_cgpa ?? $semesterMinCgpa),
                'work_mode' => $company->default_work_mode->value,
                'city' => $company->city,
                'state' => $company->state,
                'quota_remaining' => null,
                'programme_ids' => $company->fallbackProgrammes->pluck('id')->all(),
                'programme_names' => $company->fallbackProgrammes->pluck('name')->all(),
                'institute_ids' => $company->fallbackProgrammes->pluck('institute_id')->unique()->values()->all(),
                'skills' => $skills,
                'embedding' => $company->profile_embedding,
                'embedding_model' => $company->embedding_model,
                'alumni' => $this->mapAlumni($company),
                'updated_at' => $company->updated_at?->toIso8601String(),
            ];
        }

        return $targets;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mapAlumni(Company $company): array
    {
        return $company->alumniPlacements->map(static fn ($a): array => [
            'id' => $a->id,
            'programme_id' => $a->programme_id,
            'completion_status' => $a->completion_status,
            'final_mark' => (float) $a->final_mark,
            'alumni_rating' => (float) $a->alumni_rating,
            'converted_to_fulltime' => (bool) $a->converted_to_fulltime,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $studentData
     */
    private function profileFingerprint(array $studentData): string
    {
        return hash('sha256', json_encode([
            $studentData['programme_id'],
            number_format((float) $studentData['cgpa'], 2),
            $studentData['briefing_attended'],
            $studentData['eligibility_override'],
            $studentData['skills'],
            $studentData['preferred_states'],
            $studentData['preferred_cities'],
            $studentData['preferred_work_modes'],
            $studentData['embedding_model'],
            $studentData['embedding_updated_at'],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $target
     * @param  array<string, int|float>  $weights
     */
    private function targetFingerprint(array $target, array $weights): string
    {
        ksort($weights);

        return hash('sha256', json_encode([
            $target['target_type'],
            $target['target_id'],
            $target['min_cgpa'],
            $target['work_mode'],
            $target['city'],
            $target['state'],
            $target['programme_ids'],
            array_keys($target['skills']),
            $target['embedding_model'],
            count($target['alumni']),
            md5(json_encode($target['alumni'])),
            $target['updated_at'],
            $weights,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    private function formatItem(array $target, RecommendationCache $row): array
    {
        return [
            'target_type' => $row->target_type->value,
            'target_id' => $row->target_id,
            'company_id' => $row->company_id,
            'company_name' => $target['company_name'],
            'title' => $target['title'],
            'description' => $target['description'],
            'allowance_myr' => $target['allowance_myr'],
            'min_cgpa' => $target['min_cgpa'],
            'work_mode' => $target['work_mode'],
            'city' => $target['city'],
            'state' => $target['state'],
            'quota_remaining' => $target['quota_remaining'],
            'fit_score' => (float) $row->fit_score,
            'sub_scores' => $row->sub_scores,
            'hard_constraints' => $row->hard_constraints,
            'explanations' => $row->explanations,
            'computed_at' => $row->computed_at?->toIso8601String(),
        ];
    }
}
