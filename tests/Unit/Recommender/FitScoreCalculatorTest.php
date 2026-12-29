<?php

declare(strict_types=1);

use App\Services\AI\EmbeddingService;
use App\Services\Recommender\FitScoreCalculator;

it('matches exact hand-calculated 6-factor Fit Score formula to 0.01 precision', function () {
    $calc = new FitScoreCalculator();
    $weights = [
        'programme' => 25,
        'skills_exact' => 20,
        'cgpa' => 15,
        'semantic' => 15,
        'alumni' => 15,
        'location_mode' => 10,
    ];

    $unitVec = EmbeddingService::l2Normalize([1.0, 0.0, 0.0]);

    $student = [
        'programme_id' => 1,
        'programme_name' => 'BSc Software Engineering',
        'institute_id' => 1,
        'cgpa' => 3.50,
        'briefing_attended' => true,
        'eligibility_override' => false,
        'skills' => [
            10 => 'ADVANCED',     // weight 1.00
            11 => 'INTERMEDIATE', // weight 0.85
        ],
        'preferred_states' => ['Selangor'],
        'preferred_cities' => ['Cyberjaya'],
        'preferred_work_modes' => ['HYBRID'],
        'embedding' => $unitVec,
        'embedding_model' => 'ollama:nomic-embed-text:3',
    ];

    $target = [
        'target_type' => 'OPENING',
        'programme_ids' => [1],
        'programme_names' => ['BSc Software Engineering'],
        'institute_ids' => [1],
        'min_cgpa' => 3.00,
        'skills' => [
            10 => ['name' => 'Laravel', 'is_required' => true],  // r=2.0 -> 2.0*1.00 = 2.0
            11 => ['name' => 'MySQL', 'is_required' => false],   // r=1.0 -> 1.0*0.85 = 0.85
        ],
        'city' => 'Cyberjaya',
        'state' => 'Selangor',
        'work_mode' => 'HYBRID',
        'embedding' => $unitVec, // cos = 1.0 -> clamp((1-0.25)/0.60,0,1) = 1.0 -> S_sem = 100
        'embedding_model' => 'ollama:nomic-embed-text:3',
        'alumni' => [], // Neutral prior -> S_alumni = 50.00
    ];

    // Expected sub-scores:
    // S_prog = 100.00
    // S_cgpa = 75 + 25 * ((3.50 - 3.00) / (4.00 - 3.00)) = 87.50
    // S_skills = 100 * (2.85 / 3.00) = 95.00
    // S_sem = 100.00
    // S_loc = 0.70*100 + 0.30*100 = 100.00
    // S_alumni = 50.00
    // Total = (25*100 + 15*87.5 + 20*95 + 15*100 + 10*100 + 15*50) / 100 = 89.625 -> 89.63
    $res = $calc->calculate($student, $target, $weights);

    expect($res['sub_scores']['programme'])->toBe(100.0)
        ->and($res['sub_scores']['cgpa'])->toBe(87.5)
        ->and($res['sub_scores']['skills_exact'])->toBe(95.0)
        ->and($res['sub_scores']['semantic'])->toBe(100.0)
        ->and($res['sub_scores']['location_mode'])->toBe(100.0)
        ->and($res['sub_scores']['alumni'])->toBe(50.0)
        ->and($res['fit_score'])->toBe(89.63)
        ->and($res['hard_constraints']['eligible'])->toBeTrue()
        ->and($res['semantic_degraded'])->toBeFalse();
});

it('rejects weights not summing to 100 or negative values', function () {
    expect(fn () => FitScoreCalculator::validateWeights([
        'programme' => 50, 'skills_exact' => 20, 'cgpa' => 15, 'semantic' => 15, 'alumni' => 15, 'location_mode' => 10,
    ]))->toThrow(InvalidArgumentException::class, 'sum exactly to 100');

    expect(fn () => FitScoreCalculator::validateWeights([
        'programme' => -5, 'skills_exact' => 30, 'cgpa' => 15, 'semantic' => 25, 'alumni' => 25, 'location_mode' => 10,
    ]))->toThrow(InvalidArgumentException::class, 'cannot be negative');
});

it('penalizes below min_cgpa with hard warning flag and renormalizes when embeddings missing', function () {
    $calc = new FitScoreCalculator();
    $weights = config('intralink.defaults.recommender_weights');

    $student = [
        'programme_id' => 1, 'programme_name' => 'BSE', 'institute_id' => 1,
        'cgpa' => 2.80, 'briefing_attended' => true, 'eligibility_override' => false,
        'skills' => [], 'preferred_states' => [], 'preferred_cities' => [], 'preferred_work_modes' => [],
        'embedding' => null, 'embedding_model' => null,
    ];
    $target = [
        'target_type' => 'OPENING', 'programme_ids' => [1], 'programme_names' => ['BSE'], 'institute_ids' => [1],
        'min_cgpa' => 3.00, 'skills' => [], 'city' => 'Melaka', 'state' => 'Melaka', 'work_mode' => 'ON_SITE',
        'embedding' => null, 'embedding_model' => null, 'alumni' => [],
    ];

    $res = $calc->calculate($student, $target, $weights);

    // S_cgpa = max(0, 40 - 80 * (3.00 - 2.80)) = 24.00
    expect($res['sub_scores']['cgpa'])->toBe(24.0)
        ->and($res['sub_scores']['semantic'])->toBeNull()
        ->and($res['semantic_degraded'])->toBeTrue()
        ->and($res['hard_constraints']['eligible'])->toBeFalse()
        ->and($res['hard_constraints']['warnings'][0])->toContain('Below minimum CGPA 3.00');
});

it('applies Bayesian smoothing so proven multi-cohort alumni outperform a single lucky outlier', function () {
    $calc = new FitScoreCalculator();
    $weights = config('intralink.defaults.recommender_weights');
    $baseStudent = [
        'programme_id' => 1, 'programme_name' => 'BSE', 'institute_id' => 1,
        'cgpa' => 3.5, 'briefing_attended' => true, 'eligibility_override' => false,
        'skills' => [], 'preferred_states' => [], 'preferred_cities' => [], 'preferred_work_modes' => [],
        'embedding' => null, 'embedding_model' => null,
    ];
    $baseTarget = [
        'target_type' => 'OPENING', 'programme_ids' => [1], 'programme_names' => ['BSE'], 'institute_ids' => [1],
        'min_cgpa' => 2.5, 'skills' => [], 'city' => 'KL', 'state' => 'KL', 'work_mode' => 'ON_SITE',
        'embedding' => null, 'embedding_model' => null,
    ];

    $singleOutlier = array_merge($baseTarget, ['alumni' => [
        ['programme_id' => 1, 'completion_status' => 'COMPLETED', 'alumni_rating' => 5.0, 'final_mark' => 95.0, 'converted_to_fulltime' => true],
    ]]);
    $tenProven = array_merge($baseTarget, ['alumni' => array_fill(0, 10, [
        'programme_id' => 1, 'completion_status' => 'COMPLETED', 'alumni_rating' => 4.9, 'final_mark' => 92.0, 'converted_to_fulltime' => true,
    ])]);

    $s1 = $calc->calculate($baseStudent, $singleOutlier, $weights)['sub_scores']['alumni'];
    $s10 = $calc->calculate($baseStudent, $tenProven, $weights)['sub_scores']['alumni'];

    expect($s10)->toBeGreaterThan($s1);
});
