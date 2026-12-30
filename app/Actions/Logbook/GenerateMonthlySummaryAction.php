<?php

declare(strict_types=1);

namespace App\Actions\Logbook;

use App\Ai\Agents\MonthlySummaryAgent;
use App\Exceptions\InsufficientLogbookEntriesException;
use App\Models\LogbookEntry;
use App\Models\LogbookMonth;
use App\Models\Placement;
use App\Services\AI\AiHealthService;
use App\Services\AI\PromptPiiScrubber;
use Laravel\Ai\Ai;
use RuntimeException;

class GenerateMonthlySummaryAction
{
    private const MAX_CONTEXT_CHARS = 9000;

    public function __construct(
        private readonly AiHealthService $health,
        private readonly PromptPiiScrubber $scrubber,
    ) {}

    /**
     * Generates a Monthly Logbook Analysis strictly grounded in that student's
     * saved daily entries for the specified 4-week rolling month.
     *
     * @return array{suggested_title: string, student_remarks: string, key_accomplishments: list<string>, skills_demonstrated: list<string>, grounded_entry_dates: list<string>, limited_entries_warning: bool, entry_count: int, provider: string, model: string}
     */
    public function execute(Placement $placement, LogbookMonth $month): array
    {
        $entries = LogbookEntry::query()
            ->where('placement_id', $placement->id)
            ->where('logbook_month_id', $month->id)
            ->orderBy('entry_date')
            ->get();

        if ($entries->isEmpty()) {
            throw new InsufficientLogbookEntriesException(
                "Add at least 1 daily entry for Month-{$month->month_number} before generating a Monthly Summary."
            );
        }

        $isFaked = Ai::hasFakeGatewayFor(MonthlySummaryAgent::class);
        $provider = $isFaked ? (string) config('ai.default', 'ollama') : $this->health->resolveTextProvider();

        if ($provider === null) {
            throw new RuntimeException('Local AI is offline — you can continue writing and submitting your Monthly Summary manually.');
        }

        $validDates = $entries->map(fn (LogbookEntry $e): string => $e->entry_date->toDateString())->all();
        $lines = [];
        foreach ($entries as $entry) {
            $lines[] = sprintf(
                '[%s] %s | Tasks: %s | Output: %s | Reflection: %s',
                $entry->entry_date->toDateString(),
                $this->scrubber->scrub($entry->title),
                $this->scrubber->scrub($entry->task_description),
                $this->scrubber->scrub($entry->activities_produced),
                $this->scrubber->scrub($entry->comments_conclusion),
            );
        }

        $formatted = implode("\n", $lines);
        if (mb_strlen($formatted) > self::MAX_CONTEXT_CHARS) {
            // Deterministic proportional compaction keeping every logged day represented inside 4096 ctx
            $perEntryBudget = max(120, (int) floor(8400 / $entries->count()));
            $lines = array_map(
                static fn (string $line): string => mb_substr($line, 0, $perEntryBudget),
                $lines
            );
            $formatted = implode("\n", $lines);
        }

        $prompt = "Month-{$month->month_number} ({$month->start_date->toDateString()} to {$month->end_date->toDateString()})\n"
            ."Total Daily Entries: {$entries->count()}\n\n"
            .$formatted;

        $response = (new MonthlySummaryAgent())->prompt(
            prompt: $prompt,
            provider: $provider,
            timeout: (int) config('ai.providers.ollama.options.timeout', 45),
        );

        $data = $response->structured ?? [];

        // Post-validation guard: strip any hallucinated dates not in DB entries
        $rawDates = is_array($data['grounded_entry_dates'] ?? null) ? $data['grounded_entry_dates'] : [];
        $groundedDates = array_values(array_intersect($rawDates, $validDates));

        return [
            'suggested_title' => trim((string) ($data['suggested_title'] ?? '')),
            'student_remarks' => trim((string) ($data['student_remarks'] ?? '')),
            'key_accomplishments' => array_values(array_map('strval', is_array($data['key_accomplishments'] ?? null) ? $data['key_accomplishments'] : [])),
            'skills_demonstrated' => array_values(array_map('strval', is_array($data['skills_demonstrated'] ?? null) ? $data['skills_demonstrated'] : [])),
            'grounded_entry_dates' => $groundedDates,
            'limited_entries_warning' => $entries->count() < 3,
            'entry_count' => $entries->count(),
            'provider' => $provider,
            'model' => $this->health->chatModelForProvider($provider),
        ];
    }
}
