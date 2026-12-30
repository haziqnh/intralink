<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Ai\Agents\PolicyChatbotAgent;
use App\Models\PolicyChunk;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Ai;
use Laravel\Ai\Embeddings;

class PolicyRagService
{
    /** @var array<string, string> */
    private const ACRONYM_MAP = [
        '/\bMC\b/i' => 'MC medical certificate sick leave',
        '/\bIC\b/i' => 'IC NRIC identity card',
        '/\bHR\b/i' => 'HR human resource company',
        '/\bUSV\b/i' => 'USV university supervisor',
        '/\bCSV\b/i' => 'CSV company supervisor',
    ];

    public function __construct(
        private readonly AiHealthService $health,
        private readonly EmbeddingService $embeddings,
        private readonly PromptInjectionScanner $scanner,
        private readonly ?PromptPiiScrubber $scrubber = null,
    ) {}

    /**
     * Executes full hybrid MySQL FULLTEXT + in-PHP cosine similarity + weighted RRF
     * RAG pipeline with pre-LLM confidence gate, salted XML sandboxing, post-LLM
     * citation verifier, and graceful offline FULLTEXT excerpt degradation.
     *
     * @return array{answer: string, citations: list<array{id: string, doc_title: string, section: string, excerpt: string}>, refused: bool, mode: string, max_cosine: float, max_fulltext: float}
     */
    public function answer(string $rawQuestion): array
    {
        $refusal = (string) config('intralink.rag.refusal_message');
        $question = $this->scanner->sanitizeUserQuery($rawQuestion);
        if ($this->scrubber !== null) {
            $question = $this->scrubber->scrub($question);
        }

        if ($question === '') {
            return [
                'answer' => $refusal,
                'citations' => [],
                'refused' => true,
                'mode' => 'empty_query',
                'max_cosine' => 0.0,
                'max_fulltext' => 0.0,
            ];
        }

        // 1. Lexical branch: MySQL 8 FULLTEXT Top-20
        $lexicalResults = $this->fulltextSearch($question, (int) config('intralink.rag.lexical_top_k', 20));
        $maxFt = $lexicalResults === [] ? 0.0 : (float) max(array_column($lexicalResults, 'ft_score'));

        // 2. Semantic branch: L2-normalized in-PHP cosine similarity Top-20
        $embedProvider = Embeddings::isFaked()
            ? (string) config('ai.default_for_embeddings', 'ollama')
            : $this->health->resolveEmbeddingProvider();

        $semanticResults = [];
        $maxCos = 0.0;

        if ($embedProvider !== null) {
            $queryEmbed = $this->embeddings->embedBatch([$question], $embedProvider);
            if ($queryEmbed !== null && isset($queryEmbed['vectors'][0])) {
                $semanticResults = $this->cosineSearch(
                    $queryEmbed['vectors'][0],
                    $queryEmbed['model_tag'],
                    (int) config('intralink.rag.semantic_top_k', 20),
                );
                $maxCos = $semanticResults === [] ? 0.0 : (float) max(array_column($semanticResults, 'cos_score'));
            }
        }

        // 3. Weighted Reciprocal Rank Fusion (alpha_sem=0.65, alpha_lex=0.35, k=60)
        $fused = $this->reciprocalRankFusion($semanticResults, $lexicalResults);
        $topChunks = array_slice($fused, 0, (int) config('intralink.rag.final_top_k', 5));

        // 4. Pre-LLM Dual Confidence Refusal Gate
        $minCos = (float) config('intralink.rag.min_cosine_confidence', 0.42);
        $minFt = (float) config('intralink.rag.min_fulltext_confidence', 1.50);

        if ($topChunks === [] || ($maxCos < $minCos && $maxFt < $minFt)) {
            return [
                'answer' => $refusal,
                'citations' => [],
                'refused' => true,
                'mode' => 'confidence_refusal',
                'max_cosine' => round($maxCos, 4),
                'max_fulltext' => round($maxFt, 4),
            ];
        }

        // 5. Build citation lookup map with token cap (~2,200 tokens)
        $tokenBudget = (int) config('intralink.rag.context_max_tokens', 2200);
        $usedTokens = 0;
        $selected = [];

        foreach ($topChunks as $chunk) {
            $est = max(1, (int) $chunk['token_estimate']);
            if ($selected !== [] && $usedTokens + $est > $tokenBudget) {
                break;
            }
            $labelId = 'C'.$chunk['id'];
            $selected[$labelId] = $chunk;
            $usedTokens += $est;
        }

        $textProvider = Ai::hasFakeGatewayFor(PolicyChatbotAgent::class)
            ? (string) config('ai.default', 'ollama')
            : $this->health->resolveTextProvider();

        // 6. Offline graceful degradation (no LLM available -> return official FULLTEXT excerpts)
        if ($textProvider === null) {
            $excerpts = array_slice(array_values($selected), 0, 3);
            $lines = ["Local AI is currently offline. Here are the most relevant official INTRA policy excerpts:"];
            $citations = [];

            foreach ($excerpts as $item) {
                $lines[] = "• [{$item['doc_title']} — {$item['section_heading']}]: ".mb_substr($item['content'], 0, 350).'…';
                $citations[] = [
                    'id' => 'C'.$item['id'],
                    'doc_title' => $item['doc_title'],
                    'section' => $item['section_heading'],
                    'excerpt' => mb_substr($item['content'], 0, 220),
                ];
            }

            return [
                'answer' => implode("\n\n", $lines),
                'citations' => $citations,
                'refused' => false,
                'mode' => 'offline_fulltext_excerpts',
                'max_cosine' => round($maxCos, 4),
                'max_fulltext' => round($maxFt, 4),
            ];
        }

        // 7. Salted XML Context Sandboxing (defends against delimiter breakout / prompt injection)
        $nonce = bin2hex(random_bytes(4));
        $xmlLines = ["<policy_context_{$nonce}>"];
        foreach ($selected as $labelId => $item) {
            $safeDoc = htmlspecialchars($item['doc_title'], ENT_QUOTES | ENT_XML1);
            $safeSec = htmlspecialchars($item['section_heading'], ENT_QUOTES | ENT_XML1);
            $xmlLines[] = "  <chunk id=\"{$labelId}\" doc=\"{$safeDoc}\" section=\"{$safeSec}\">";
            $xmlLines[] = '    '.str_replace("</policy_context", '&lt;/policy_context', $item['content']);
            $xmlLines[] = '  </chunk>';
        }
        $xmlLines[] = "</policy_context_{$nonce}>";
        $xmlLines[] = "\nStudent Question: {$question}";

        $response = (new PolicyChatbotAgent())->prompt(
            prompt: implode("\n", $xmlLines),
            provider: $textProvider,
            timeout: (int) config('ai.providers.ollama.options.timeout', 45),
        );

        $data = $response->structured ?? [];
        $answerFound = (bool) ($data['answer_found'] ?? false);
        $rawCited = is_array($data['cited_chunk_ids'] ?? null) ? $data['cited_chunk_ids'] : [];
        $validCitedIds = array_values(array_intersect(array_map('strval', $rawCited), array_keys($selected)));

        // 8. Post-LLM Citation Verifier — never allow uncited or hallucinated answers through
        if (! $answerFound || $validCitedIds === []) {
            return [
                'answer' => $refusal,
                'citations' => [],
                'refused' => true,
                'mode' => 'citation_refusal',
                'max_cosine' => round($maxCos, 4),
                'max_fulltext' => round($maxFt, 4),
            ];
        }

        $citations = [];
        foreach ($validCitedIds as $cid) {
            $item = $selected[$cid];
            $citations[] = [
                'id' => $cid,
                'doc_title' => $item['doc_title'],
                'section' => $item['section_heading'],
                'excerpt' => mb_substr($item['content'], 0, 220),
            ];
        }

        return [
            'answer' => trim((string) ($data['answer'] ?? $refusal)),
            'citations' => $citations,
            'refused' => false,
            'mode' => "hybrid_rag_{$textProvider}",
            'max_cosine' => round($maxCos, 4),
            'max_fulltext' => round($maxFt, 4),
        ];
    }

    /**
     * Weighted Reciprocal Rank Fusion over semantic and lexical ranked lists.
     *
     * @param  list<array<string, mixed>>  $semanticResults
     * @param  list<array<string, mixed>>  $lexicalResults
     * @return list<array<string, mixed>>
     */
    public function reciprocalRankFusion(array $semanticResults, array $lexicalResults): array
    {
        $k = (int) config('intralink.rag.rrf_k', 60);
        $alphaSem = (float) config('intralink.rag.rrf_alpha_semantic', 0.65);
        $alphaLex = (float) config('intralink.rag.rrf_alpha_lexical', 0.35);

        $merged = [];

        foreach (array_values($semanticResults) as $idx => $row) {
            $id = (int) $row['id'];
            $merged[$id] = $row;
            $merged[$id]['rrf_score'] = $alphaSem / ($k + $idx + 1);
        }

        foreach (array_values($lexicalResults) as $idx => $row) {
            $id = (int) $row['id'];
            if (! isset($merged[$id])) {
                $merged[$id] = $row;
                $merged[$id]['rrf_score'] = 0.0;
            }
            $merged[$id]['rrf_score'] += $alphaLex / ($k + $idx + 1);
            $merged[$id]['ft_score'] = $row['ft_score'] ?? 0.0;
        }

        usort($merged, static fn (array $a, array $b): int => $b['rrf_score'] <=> $a['rrf_score']);

        return array_values($merged);
    }

    public function expandAcronyms(string $query): string
    {
        $expanded = $query;
        foreach (self::ACRONYM_MAP as $pattern => $replacement) {
            $expanded = preg_replace($pattern, $replacement, $expanded) ?? $expanded;
        }

        return $expanded;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fulltextSearch(string $question, int $limit): array
    {
        $expanded = $this->expandAcronyms($question);

        if (DB::getDriverName() !== 'mysql') {
            return [];
        }

        $rows = DB::select(
            'SELECT pc.id, pc.policy_document_id, pd.title AS doc_title, pc.section_heading, pc.content, pc.token_estimate,
                    MATCH(pc.section_heading, pc.content) AGAINST (? IN NATURAL LANGUAGE MODE) AS ft_score
             FROM policy_chunks pc
             INNER JOIN policy_documents pd ON pd.id = pc.policy_document_id
             WHERE pd.status = ?
               AND MATCH(pc.section_heading, pc.content) AGAINST (? IN NATURAL LANGUAGE MODE) > 0
             ORDER BY ft_score DESC
             LIMIT ?',
            [$expanded, 'ACTIVE', $expanded, $limit]
        );

        // Fallback to BOOLEAN MODE when small policy KBs hit MySQL's 50% NATURAL LANGUAGE stopword threshold
        if ($rows === []) {
            $terms = array_values(array_filter(
                preg_split('/\W+/', strtolower($expanded)) ?: [],
                static fn (string $t): bool => strlen($t) >= 3
            ));
            if ($terms !== []) {
                $boolQuery = implode(' ', array_slice($terms, 0, 8));
                $rows = DB::select(
                    'SELECT pc.id, pc.policy_document_id, pd.title AS doc_title, pc.section_heading, pc.content, pc.token_estimate,
                            MATCH(pc.section_heading, pc.content) AGAINST (? IN BOOLEAN MODE) AS ft_score
                     FROM policy_chunks pc
                     INNER JOIN policy_documents pd ON pd.id = pc.policy_document_id
                     WHERE pd.status = ?
                       AND MATCH(pc.section_heading, pc.content) AGAINST (? IN BOOLEAN MODE) > 0
                     ORDER BY ft_score DESC
                     LIMIT ?',
                    [$boolQuery, 'ACTIVE', $boolQuery, $limit]
                );
            }
        }

        return array_map(static fn (object $r): array => [
            'id' => (int) $r->id,
            'policy_document_id' => (int) $r->policy_document_id,
            'doc_title' => (string) $r->doc_title,
            'section_heading' => (string) $r->section_heading,
            'content' => (string) $r->content,
            'token_estimate' => (int) $r->token_estimate,
            'ft_score' => (float) $r->ft_score,
        ], $rows);
    }

    /**
     * @param  list<float>  $queryVector
     * @return list<array<string, mixed>>
     */
    private function cosineSearch(array $queryVector, string $modelTag, int $limit): array
    {
        $cacheKey = 'rag:chunk_vectors:'.$modelTag;

        $chunks = Cache::remember($cacheKey, 3600, function () use ($modelTag): array {
            return PolicyChunk::query()
                ->join('policy_documents', 'policy_documents.id', '=', 'policy_chunks.policy_document_id')
                ->where('policy_documents.status', 'ACTIVE')
                ->where('policy_chunks.embedding_model', $modelTag)
                ->whereNotNull('policy_chunks.embedding')
                ->get([
                    'policy_chunks.id',
                    'policy_chunks.policy_document_id',
                    'policy_documents.title as doc_title',
                    'policy_chunks.section_heading',
                    'policy_chunks.content',
                    'policy_chunks.token_estimate',
                    'policy_chunks.embedding',
                ])
                ->map(static fn (PolicyChunk $c): array => [
                    'id' => (int) $c->id,
                    'policy_document_id' => (int) $c->policy_document_id,
                    'doc_title' => (string) $c->doc_title,
                    'section_heading' => (string) $c->section_heading,
                    'content' => (string) $c->content,
                    'token_estimate' => (int) $c->token_estimate,
                    'embedding' => is_array($c->embedding) ? $c->embedding : [],
                ])
                ->all();
        });

        $scored = [];
        foreach ($chunks as $chunk) {
            if ($chunk['embedding'] === []) {
                continue;
            }
            $score = EmbeddingService::dotProduct($queryVector, $chunk['embedding']);
            unset($chunk['embedding']);
            $chunk['cos_score'] = $score;
            $scored[] = $chunk;
        }

        usort($scored, static fn (array $a, array $b): int => $b['cos_score'] <=> $a['cos_score']);

        return array_slice($scored, 0, $limit);
    }

    public static function invalidateVectorCache(?string $modelTag = null): void
    {
        if ($modelTag !== null) {
            Cache::forget('rag:chunk_vectors:'.$modelTag);

            return;
        }

        $models = PolicyChunk::query()->whereNotNull('embedding_model')->distinct()->pluck('embedding_model');
        foreach ($models as $m) {
            Cache::forget('rag:chunk_vectors:'.$m);
        }
    }
}
