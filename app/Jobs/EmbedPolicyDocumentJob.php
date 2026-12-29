<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PolicyDocumentStatus;
use App\Models\PolicyChunk;
use App\Models\PolicyDocument;
use App\Services\AI\EmbeddingService;
use App\Services\AI\PolicyChunker;
use App\Services\AI\PolicyRagService;
use App\Services\AI\PromptInjectionScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class EmbedPolicyDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(
        public readonly int $policyDocumentId,
        public readonly bool $forceReembed = false,
    ) {}

    public function handle(
        PolicyChunker $chunker,
        PromptInjectionScanner $scanner,
        EmbeddingService $embeddings,
    ): void {
        $doc = PolicyDocument::query()->find($this->policyDocumentId);
        if (! $doc) {
            return;
        }

        $scan = $scanner->scanDocument($doc->raw_content);
        if ($scan['flagged']) {
            $doc->forceFill(['status' => PolicyDocumentStatus::EmbeddingFailed])->save();

            return;
        }

        $existingByHash = $doc->chunks()
            ->whereNotNull('embedding')
            ->get()
            ->keyBy('content_hash');

        $chunkDefs = $chunker->chunk($scan['sanitized'], $doc->title);

        DB::transaction(function () use ($doc, $chunkDefs, $existingByHash): void {
            $doc->chunks()->delete();

            foreach ($chunkDefs as $def) {
                $cached = (! $this->forceReembed && $existingByHash->has($def['content_hash']))
                    ? $existingByHash->get($def['content_hash'])
                    : null;

                PolicyChunk::query()->create([
                    'policy_document_id' => $doc->id,
                    'chunk_index' => $def['chunk_index'],
                    'section_heading' => $def['section_heading'],
                    'content' => $def['content'],
                    'token_estimate' => $def['token_estimate'],
                    'content_hash' => $def['content_hash'],
                    'embedding' => $cached?->embedding,
                    'embedding_model' => $cached?->embedding_model,
                ]);
            }

            $doc->forceFill([
                'chunk_count' => count($chunkDefs),
            ])->save();
        });

        // Embed only chunks missing vectors (or forced re-embed)
        $toEmbed = $doc->chunks()->whereNull('embedding')->orderBy('chunk_index')->get();

        if ($toEmbed->isNotEmpty()) {
            $texts = $toEmbed->map(
                static fn (PolicyChunk $c): string => $c->section_heading."\n\n".$c->content
            )->all();

            $result = $embeddings->embedBatch($texts);

            if ($result !== null) {
                foreach ($toEmbed as $i => $chunk) {
                    $chunk->forceFill([
                        'embedding' => $result['vectors'][$i] ?? null,
                        'embedding_model' => $result['model_tag'],
                    ])->save();
                }

                PolicyRagService::invalidateVectorCache($result['model_tag']);
            }
        }

        $doc->forceFill([
            'status' => PolicyDocumentStatus::Active,
            'last_indexed_at' => now(),
        ])->save();

        PolicyRagService::invalidateVectorCache();
    }
}
