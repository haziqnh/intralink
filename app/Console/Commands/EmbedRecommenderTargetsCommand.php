<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\InternshipOpening;
use App\Models\StudentProfile;
use App\Services\AI\AiHealthService;
use App\Services\AI\EmbeddingService;
use App\Services\Recommender\RecommendationCacheService;
use Illuminate\Console\Command;

class EmbedRecommenderTargetsCommand extends Command
{
    protected $signature = 'intralink:embed-recommender {--force : Re-embed even if vector already exists}';

    protected $description = 'Generates L2-normalized JSON embeddings for student profiles (no PII), companies, and openings.';

    public function handle(AiHealthService $health, EmbeddingService $embeddings): int
    {
        $provider = $health->resolveEmbeddingProvider();
        if ($provider === null) {
            $this->warn('Embedding provider is offline — recommender will continue cleanly in Deterministic Mode.');

            return self::SUCCESS;
        }

        $this->info("Embedding provider resolved: {$provider}");
        $force = (bool) $this->option('force');

        // 1. Students (PDPA: STRICTLY excludes NRIC, name, CGPA, phone, and address)
        $students = StudentProfile::query()
            ->with(['programme', 'skills'])
            ->when(! $force, fn ($q) => $q->whereNull('profile_embedding'))
            ->get();

        if ($students->isNotEmpty()) {
            $texts = $students->map(static function (StudentProfile $s): string {
                $skillNames = $s->skills->pluck('name')->implode(', ');

                return "Programme: {$s->programme->name}. Skills: {$skillNames}. Interests: {$s->career_interests}";
            })->all();

            $res = $embeddings->embedBatch($texts, $provider);
            if ($res !== null) {
                foreach ($students as $i => $student) {
                    $student->forceFill([
                        'profile_embedding' => $res['vectors'][$i] ?? null,
                        'embedding_model' => $res['model_tag'],
                        'embedding_updated_at' => now(),
                    ])->saveQuietly();
                }
                $this->line("Embedded {$students->count()} student profile(s) ({$res['model_tag']}).");
            }
        }

        // 2. Verified Companies (used for fallback matching)
        $companies = Company::query()
            ->with('fallbackSkills')
            ->where('verification_status', VerificationStatus::Verified->value)
            ->when(! $force, fn ($q) => $q->whereNull('profile_embedding'))
            ->get();

        if ($companies->isNotEmpty()) {
            $texts = $companies->map(static function (Company $c): string {
                $skillNames = $c->fallbackSkills->pluck('name')->implode(', ');

                return "Company: {$c->name}. Sector: {$c->nature_of_business}. Summary: {$c->profile_summary}. Skills: {$skillNames}";
            })->all();

            $res = $embeddings->embedBatch($texts, $provider);
            if ($res !== null) {
                foreach ($companies as $i => $company) {
                    $company->forceFill([
                        'profile_embedding' => $res['vectors'][$i] ?? null,
                        'embedding_model' => $res['model_tag'],
                        'embedding_updated_at' => now(),
                    ])->saveQuietly();
                }
                $this->line("Embedded {$companies->count()} company profile(s) ({$res['model_tag']}).");
            }
        }

        // 3. Open Internship Openings
        $openings = InternshipOpening::query()
            ->with(['company', 'skills'])
            ->when(! $force, fn ($q) => $q->whereNull('requirements_embedding'))
            ->get();

        if ($openings->isNotEmpty()) {
            $texts = $openings->map(static function (InternshipOpening $o): string {
                $skillNames = $o->skills->pluck('name')->implode(', ');

                return "Role: {$o->title}. Sector: {$o->company->nature_of_business}. Description: {$o->description}. Skills: {$skillNames}";
            })->all();

            $res = $embeddings->embedBatch($texts, $provider);
            if ($res !== null) {
                foreach ($openings as $i => $opening) {
                    $opening->forceFill([
                        'requirements_embedding' => $res['vectors'][$i] ?? null,
                        'embedding_model' => $res['model_tag'],
                        'embedding_updated_at' => now(),
                    ])->saveQuietly();
                }
                $this->line("Embedded {$openings->count()} internship opening(s) ({$res['model_tag']}).");
            }
        }

        RecommendationCacheService::invalidateAll();
        $this->info('Recommender cache invalidated and ready.');

        return self::SUCCESS;
    }
}
