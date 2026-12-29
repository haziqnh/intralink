<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\EmbedPolicyDocumentJob;
use App\Models\PolicyDocument;
use App\Services\AI\AiHealthService;
use App\Services\AI\PolicyChunker;
use App\Services\AI\PromptInjectionScanner;
use App\Services\AI\EmbeddingService;
use Illuminate\Console\Command;

class EmbedPolicyDocumentsCommand extends Command
{
    protected $signature = 'intralink:embed-policies {--force : Re-embed all chunks even if unchanged}';

    protected $description = 'Chunks and embeds active/pending INTRA Policy RAG documents using Ollama (or Gemini fallback).';

    public function handle(
        AiHealthService $health,
        PolicyChunker $chunker,
        PromptInjectionScanner $scanner,
        EmbeddingService $embeddings,
    ): int {
        $docs = PolicyDocument::query()->orderBy('id')->get();
        if ($docs->isEmpty()) {
            $this->warn('No policy documents found. Run PolicyDocumentsSeeder first.');

            return self::SUCCESS;
        }

        $provider = $health->resolveEmbeddingProvider();
        $this->info('Embedding provider resolved: '.($provider ?? 'OFFLINE (will chunk only for FULLTEXT)'));

        $force = (bool) $this->option('force');
        foreach ($docs as $doc) {
            $this->line("Indexing #{$doc->id}: {$doc->title}...");
            (new EmbedPolicyDocumentJob($doc->id, $force))->handle($chunker, $scanner, $embeddings);
        }

        $this->info("Completed indexing {$docs->count()} policy document(s).");

        return self::SUCCESS;
    }
}
