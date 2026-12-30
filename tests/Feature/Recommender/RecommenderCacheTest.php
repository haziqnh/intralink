<?php

declare(strict_types=1);

use App\Models\AlumniPlacement;
use App\Models\Company;
use App\Models\RecommendationCache;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Recommender\RecommendationCacheService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('includes company-level fallback matches for verified companies with zero openings and caches results', function () {
    $nurul = StudentProfile::where('student_id_no', 'UTN202300102')->firstOrFail();
    $service = app(RecommendationCacheService::class);

    $ranked = $service->getRankedForStudent($nurul);

    $fallbacks = $ranked->where('target_type', 'COMPANY_FALLBACK');
    expect($ranked->count())->toBe(28) // 26 open openings + 2 verified fallback companies
        ->and($fallbacks->count())->toBe(2)
        ->and($fallbacks->pluck('company_name')->all())->toContain('Perdana Microgrid Systems Sdn. Bhd.')
        ->and($fallbacks->pluck('company_name')->all())->toContain('Bintang Analytics Lab Sdn. Bhd.')
        ->and(RecommendationCache::where('student_profile_id', $nurul->id)->count())->toBe(28);

    // Explanations must be strictly generic (zero UniKL)
    $allText = json_encode($ranked->pluck('explanations')->all());
    expect($allText)->not->toContain('UniKL');

    // Second call uses cache directly (< 30 ms typical)
    $t0 = microtime(true);
    $cached = $service->getRankedForStudent($nurul);
    $ms = (microtime(true) - $t0) * 1000;
    expect($cached->count())->toBe(28)
        ->and($ms)->toBeLessThan(250);
});

it('flags below-CGPA and unbriefed students with hard constraint warnings and renders Student UI', function () {
    $chong = StudentProfile::where('student_id_no', 'UTN202300103')->firstOrFail(); // CGPA 2.38
    $kavitha = StudentProfile::where('student_id_no', 'UTN202300104')->firstOrFail(); // Unbriefed
    $service = app(RecommendationCacheService::class);

    $chongRanked = $service->getRankedForStudent($chong);
    expect($chongRanked->every(fn (array $i): bool => $i['hard_constraints']['eligible'] === false))->toBeTrue();

    $kavithaRanked = $service->getRankedForStudent($kavitha);
    expect($kavithaRanked->first()['hard_constraints']['warnings'])->toContain('Complete Briefing Session before applying');

    // Student route renders Livewire SmartRecommenderBoard cleanly
    $nurulUser = User::where('email', 'nurul.izzah@student.utn.test')->firstOrFail();
    $this->actingAs($nurulUser, 'web')
        ->get(route('student.recommendations'))
        ->assertOk()
        ->assertSee('Smart Internship Recommender')
        ->assertSee('Company Profile Match (General Application)');
});

it('invalidates recommendation_cache immediately on student, company, alumni, and weights updates', function () {
    $nurul = StudentProfile::where('student_id_no', 'UTN202300102')->firstOrFail();
    $service = app(RecommendationCacheService::class);
    $service->getRankedForStudent($nurul);
    expect(RecommendationCache::where('student_profile_id', $nurul->id)->count())->toBe(28);

    // 1. Student update busts student's cache
    $nurul->forceFill(['cgpa' => 3.55])->save();
    expect(RecommendationCache::where('student_profile_id', $nurul->id)->count())->toBe(0);

    // 2. Company update busts that company's rows
    $service->getRankedForStudent($nurul->refresh());
    $company = Company::where('ssm_number', '201901012345 (1321673-X)')->firstOrFail();
    $before = RecommendationCache::where('company_id', $company->id)->count();
    expect($before)->toBeGreaterThan(0);
    $company->forceFill(['profile_summary' => 'Updated cloud summary'])->save();
    expect(RecommendationCache::where('company_id', $company->id)->count())->toBe(0);

    // 3. Alumni placement insert busts company's rows
    $service->getRankedForStudent($nurul->refresh());
    AlumniPlacement::create([
        'company_id' => $company->id,
        'programme_id' => $nurul->programme_id,
        'cohort_code' => '2026-S1',
        'anonymised_ref' => 'ALM-TEST-CACHE-001',
        'completion_status' => 'COMPLETED',
        'final_mark' => 91.00,
        'alumni_rating' => 4.8,
        'converted_to_fulltime' => true,
    ]);
    expect(RecommendationCache::where('company_id', $company->id)->count())->toBe(0);

    // 4. Weights update flushes entire table
    $service->getRankedForStudent($nurul->refresh());
    expect(RecommendationCache::count())->toBeGreaterThan(0);
    $setting = SystemSetting::where('setting_key', 'recommender.weights')->firstOrFail();
    $setting->forceFill(['value' => [
        'programme' => 30, 'skills_exact' => 20, 'cgpa' => 15, 'semantic' => 10, 'alumni' => 15, 'location_mode' => 10,
    ]])->save();
    expect(RecommendationCache::count())->toBe(0);
});
