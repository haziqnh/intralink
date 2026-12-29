<?php

declare(strict_types=1);

namespace App\Services\Recommender;

use App\Enums\ProficiencyLevel;
use App\Services\AI\EmbeddingService;
use InvalidArgumentException;

class FitScoreCalculator
{
    /** @var list<string> */
    public const WEIGHT_KEYS = ['programme', 'cgpa', 'skills_exact', 'semantic', 'location_mode', 'alumni'];

    /**
     * Validates that all weights are non-negative numbers summing exactly to 100.
     *
     * @param  array<string, int|float>  $weights
     */
    public static function validateWeights(array $weights): void
    {
        $sum = 0.0;
        foreach (self::WEIGHT_KEYS as $key) {
            if (! array_key_exists($key, $weights)) {
                throw new InvalidArgumentException("Missing recommender weight key: {$key}.");
            }
            $val = (float) $weights[$key];
            if ($val < 0) {
                throw new InvalidArgumentException("Weight '{$key}' cannot be negative.");
            }
            $sum += $val;
        }

        if (abs($sum - 100.0) > 0.001) {
            throw new InvalidArgumentException("Recommender weights must sum exactly to 100 (got {$sum}).");
        }
    }

    /**
     * Computes exact 6-factor Fit Score (0.00–100.00%) matching 04-ai-rag-and-recommender.md §4.2.
     *
     * @param  array<string, mixed>  $student
     * @param  array<string, mixed>  $target
     * @param  array<string, int|float>  $weights
     * @return array{fit_score: float, sub_scores: array<string, float|null>, hard_constraints: array{eligible: bool, warnings: list<string>}, semantic_degraded: bool, stats: array<string, mixed>}
     */
    public function calculate(array $student, array $target, array $weights): array
    {
        self::validateWeights($weights);

        $warnings = [];
        $blocking = false;

        // 1. Programme Match (S_prog)
        $targetProgIds = $target['programme_ids'] ?? [];
        $targetInstituteIds = $target['institute_ids'] ?? [];
        if (in_array($student['programme_id'], $targetProgIds, true)) {
            $sProg = 100.0;
            $progMatchType = 'exact';
        } elseif ($targetProgIds !== [] && in_array($student['institute_id'], $targetInstituteIds, true)) {
            $sProg = 65.0;
            $progMatchType = 'institute';
        } elseif ($targetProgIds === []) {
            $sProg = 50.0;
            $progMatchType = 'any';
        } else {
            $sProg = 15.0;
            $progMatchType = 'mismatch';
            $preferred = implode(', ', $target['programme_names'] ?? []);
            $warnings[] = $preferred !== '' ? "Target programme prefers {$preferred}" : 'Programme mismatch with target preferences';
        }

        // 2. CGPA Eligibility & Strength (S_cgpa)
        $g = (float) $student['cgpa'];
        $gMin = (float) $target['min_cgpa'];
        if ($g >= $gMin) {
            $sCgpa = min(100.0, 75.0 + 25.0 * (($g - $gMin) / max(0.01, 4.00 - $gMin)));
            $cgpaBelow = false;
        } else {
            $sCgpa = max(0.0, 40.0 - 80.0 * ($gMin - $g));
            $cgpaBelow = true;
            $blocking = true;
            $warnings[] = sprintf('Below minimum CGPA %.2f (Your CGPA: %.2f)', $gMin, $g);
        }

        if (! ($student['briefing_attended'] ?? false) && ! ($student['eligibility_override'] ?? false)) {
            $blocking = true;
            $warnings[] = 'Complete Briefing Session before applying';
        }

        // 3. Exact Skills Overlap (S_skills)
        $targetSkills = $target['skills'] ?? []; // [skill_id => ['name' => ..., 'is_required' => bool]]
        $studentSkills = $student['skills'] ?? []; // [skill_id => 'BEGINNER'|'INTERMEDIATE'|'ADVANCED']
        $matchedSkillNames = [];
        $missingSkillNames = [];

        if ($targetSkills === []) {
            $sSkills = 50.0;
        } else {
            $numerator = 0.0;
            $denominator = 0.0;
            foreach ($targetSkills as $skillId => $skillMeta) {
                $rS = ! empty($skillMeta['is_required']) ? 2.0 : 1.0;
                $denominator += $rS;

                if (isset($studentSkills[$skillId])) {
                    $prof = ProficiencyLevel::tryFrom((string) $studentSkills[$skillId]) ?? ProficiencyLevel::Intermediate;
                    $numerator += $rS * $prof->weight();
                    $matchedSkillNames[] = (string) $skillMeta['name'];
                } else {
                    $missingSkillNames[] = (string) $skillMeta['name'];
                }
            }
            $sSkills = $denominator > 0 ? 100.0 * ($numerator / $denominator) : 50.0;
        }

        // 4. AI Semantic Similarity (S_sem) with graceful renormalization
        $sVec = $student['embedding'] ?? null;
        $tVec = $target['embedding'] ?? null;
        $sModel = $student['embedding_model'] ?? null;
        $tModel = $target['embedding_model'] ?? null;

        $semanticDegraded = true;
        $sSem = null;
        $rawCosine = null;

        if (is_array($sVec) && is_array($tVec) && $sVec !== [] && $tVec !== [] && $sModel !== null && $sModel === $tModel) {
            $rawCosine = EmbeddingService::dotProduct($sVec, $tVec);
            $sSem = 100.0 * max(0.0, min(1.0, ($rawCosine - 0.25) / 0.60));
            $semanticDegraded = false;
        }

        // 5. Location & Work Mode (S_loc)
        $prefCities = array_map('strtolower', $student['preferred_cities'] ?? []);
        $prefStates = array_map('strtolower', $student['preferred_states'] ?? []);
        $prefModes = array_map('strtoupper', $student['preferred_work_modes'] ?? []);
        $tCity = strtolower((string) ($target['city'] ?? ''));
        $tState = strtolower((string) ($target['state'] ?? ''));
        $tMode = strtoupper((string) ($target['work_mode'] ?? 'ON_SITE'));

        if ($tMode === 'WFH' || ($prefCities !== [] && in_array($tCity, $prefCities, true))) {
            $lScore = 100.0;
        } elseif ($prefStates !== [] && in_array($tState, $prefStates, true)) {
            $lScore = 80.0;
        } elseif ($prefCities === [] && $prefStates === []) {
            $lScore = 60.0;
        } else {
            $lScore = 20.0;
        }

        if ($prefModes === [] || in_array($tMode, $prefModes, true)) {
            $mScore = 100.0;
        } elseif ($tMode === 'HYBRID') {
            $mScore = 50.0;
        } else {
            $mScore = 20.0;
        }

        $sLoc = (0.70 * $lScore) + (0.30 * $mScore);

        // 6. Bayesian-Smoothed Historical Alumni Signal (S_alumni)
        $alumniAll = $target['alumni'] ?? [];
        $alumniProg = array_values(array_filter(
            $alumniAll,
            static fn (array $a): bool => (int) $a['programme_id'] === (int) $student['programme_id']
        ));

        if ($alumniProg !== []) {
            $sample = $alumniProg;
            $gamma = 1.00;
            $alumniScope = 'programme';
        } else {
            $sample = $alumniAll;
            $gamma = 0.85;
            $alumniScope = 'company';
        }

        $n = count($sample);
        $nCompleted = 0;
        $sumRating = 0.0;
        $sumMarkNorm = 0.0;
        $nConverted = 0;

        if ($n === 0) {
            $sAlumni = 50.00;
        } else {
            foreach ($sample as $row) {
                if (($row['completion_status'] ?? '') === 'COMPLETED') {
                    $nCompleted++;
                }
                $sumRating += (float) ($row['alumni_rating'] ?? 0);
                $sumMarkNorm += ((float) ($row['final_mark'] ?? 0)) / 100.0;
                if (! empty($row['converted_to_fulltime'])) {
                    $nConverted++;
                }
            }

            $rComp = ($nCompleted + 2.0 * 0.80) / ($n + 2.0);
            $rRate = ($sumRating + 2.0 * 3.50) / (($n + 2.0) * 5.0);
            $rPerf = ($sumMarkNorm + 2.0 * 0.75) / ($n + 2.0);
            $bConv = min(0.10, 0.15 * ($nConverted / $n));

            $sAlumni = 100.0 * $gamma * max(0.0, min(1.0, (0.35 * $rComp) + (0.35 * $rRate) + (0.20 * $rPerf) + $bConv));
        }

        // Weighted total (with clean renormalization when semantic vector unavailable)
        $subScores = [
            'programme' => round($sProg, 2),
            'cgpa' => round($sCgpa, 2),
            'skills_exact' => round($sSkills, 2),
            'semantic' => $sSem !== null ? round($sSem, 2) : null,
            'location_mode' => round($sLoc, 2),
            'alumni' => round($sAlumni, 2),
        ];

        if ($semanticDegraded) {
            $detWeightSum = max(0.0001, 100.0 - (float) $weights['semantic']);
            $scale = 100.0 / $detWeightSum;
            $fitScore = (
                ((float) $weights['programme'] * $scale * $sProg)
                + ((float) $weights['cgpa'] * $scale * $sCgpa)
                + ((float) $weights['skills_exact'] * $scale * $sSkills)
                + ((float) $weights['location_mode'] * $scale * $sLoc)
                + ((float) $weights['alumni'] * $scale * $sAlumni)
            ) / 100.0;
        } else {
            $fitScore = (
                ((float) $weights['programme'] * $sProg)
                + ((float) $weights['cgpa'] * $sCgpa)
                + ((float) $weights['skills_exact'] * $sSkills)
                + ((float) $weights['semantic'] * (float) $sSem)
                + ((float) $weights['location_mode'] * $sLoc)
                + ((float) $weights['alumni'] * $sAlumni)
            ) / 100.0;
        }

        return [
            'fit_score' => round(max(0.0, min(100.0, $fitScore)), 2),
            'sub_scores' => $subScores,
            'hard_constraints' => [
                'eligible' => ! $blocking,
                'warnings' => $warnings,
                'semantic_degraded' => $semanticDegraded,
            ],
            'semantic_degraded' => $semanticDegraded,
            'stats' => [
                'prog_match_type' => $progMatchType,
                'cgpa_below' => $cgpaBelow,
                'student_cgpa' => $g,
                'min_cgpa' => $gMin,
                'matched_skills' => $matchedSkillNames,
                'missing_skills' => $missingSkillNames,
                'total_skills' => count($targetSkills),
                'raw_cosine' => $rawCosine !== null ? round($rawCosine, 4) : null,
                'alumni_n' => $n,
                'alumni_completed' => $nCompleted,
                'alumni_avg_rating' => $n > 0 ? round($sumRating / $n, 1) : null,
                'alumni_converted' => $nConverted,
                'alumni_scope' => $alumniScope,
            ],
        ];
    }
}
