<?php

declare(strict_types=1);

namespace App\Actions\Logbook;

use App\Ai\Agents\LogbookCopilotAgent;
use App\Services\AI\AiHealthService;
use App\Services\AI\PromptPiiScrubber;
use Laravel\Ai\Ai;
use RuntimeException;

class RefineLogbookEntryAction
{
    public function __construct(
        private readonly AiHealthService $health,
        private readonly PromptPiiScrubber $scrubber,
    ) {}

    /**
     * Refines rough bullet notes into 3 structured E-Logbook fields + suggested title.
     * NEVER auto-saves to database — returns draft array for human-in-the-loop review.
     *
     * @return array{suggested_title: string, task_description: string, activities_produced: string, comments_conclusion: string, coaching_tip: string, provider: string, model: string}
     */
    public function execute(string $roughNotes, ?string $entryDate = null, ?string $keywords = null): array
    {
        $cleanNotes = $this->scrubber->scrub(mb_substr(trim($roughNotes), 0, 2000));

        if ($cleanNotes === '') {
            throw new RuntimeException('Please enter rough bullet points before invoking the AI Logbook Copilot.');
        }

        $isFaked = Ai::hasFakeGatewayFor(LogbookCopilotAgent::class);
        $provider = $isFaked ? (string) config('ai.default', 'ollama') : $this->health->resolveTextProvider();

        if ($provider === null) {
            throw new RuntimeException('Local AI is offline — you can continue typing and saving logbook entries manually.');
        }

        $prompt = "Entry Date: ".($entryDate ?: 'Not specified')."\n";
        if (filled($keywords)) {
            $prompt .= 'Keywords: '.$this->scrubber->scrub(mb_substr((string) $keywords, 0, 200))."\n";
        }
        $prompt .= "Rough Notes:\n{$cleanNotes}";

        $agent = new LogbookCopilotAgent();
        $response = $agent->prompt(
            prompt: $prompt,
            provider: $provider,
            timeout: (int) config('ai.providers.ollama.options.timeout', 45),
        );

        $data = $response->structured ?? [];

        return [
            'suggested_title' => trim((string) ($data['suggested_title'] ?? '')),
            'task_description' => trim((string) ($data['task_description'] ?? '')),
            'activities_produced' => trim((string) ($data['activities_produced'] ?? '')),
            'comments_conclusion' => trim((string) ($data['comments_conclusion'] ?? '')),
            'coaching_tip' => trim((string) ($data['coaching_tip'] ?? '')),
            'provider' => $provider,
            'model' => $this->health->chatModelForProvider($provider),
        ];
    }
}
