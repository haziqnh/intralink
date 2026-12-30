<?php

declare(strict_types=1);

namespace App\Services\AI;

use Laravel\Ai\Embeddings;

class EmbeddingService
{
    public function __construct(
        private readonly AiHealthService $health
    ) {}

    /**
     * Generates L2-normalized vectors (rounded to 6 decimal places for compact JSON storage).
     *
     * @param  list<string>  $texts
     * @return array{vectors: list<list<float>>, model_tag: string, provider: string}|null
     */
    public function embedBatch(array $texts, ?string $forcedProvider = null): ?array
    {
        if ($texts === []) {
            return null;
        }

        // Allow Embeddings::fake() in tests even if Ollama is not running
        $provider = $forcedProvider
            ?? (Embeddings::isFaked() ? (string) config('ai.default_for_embeddings', 'ollama') : $this->health->resolveEmbeddingProvider());

        if ($provider === null) {
            return null;
        }

        $pending = Embeddings::for(array_values($texts))->timeout(120);

        if ($provider === 'gemini') {
            $dims = (int) config('ai.providers.gemini.models.embeddings.dimensions', 768);
            $pending->dimensions($dims);
        }

        $response = $pending->generate(provider: $provider);

        $normalized = [];
        $dims = 0;

        foreach ($response->embeddings as $vec) {
            $unit = self::l2Normalize($vec);
            $dims = count($unit);
            $normalized[] = $unit;
        }

        return [
            'vectors' => $normalized,
            'model_tag' => $this->health->modelTagForProvider($provider, $dims ?: 768),
            'provider' => $provider,
        ];
    }

    /**
     * L2-normalizes a float vector and rounds to 6 decimal places.
     *
     * @param  array<int, float|int>  $vector
     * @return list<float>
     */
    public static function l2Normalize(array $vector): array
    {
        $sumSq = 0.0;
        foreach ($vector as $v) {
            $sumSq += ((float) $v) * ((float) $v);
        }

        $norm = sqrt($sumSq);
        if ($norm <= 1e-12) {
            return array_map(static fn ($v): float => 0.0, array_values($vector));
        }

        $out = [];
        foreach ($vector as $v) {
            $out[] = round(((float) $v) / $norm, 6);
        }

        return $out;
    }

    /**
     * Fast dot-product cosine similarity on pre-normalized unit vectors.
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function dotProduct(array $a, array $b): float
    {
        $len = min(count($a), count($b));
        $dot = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $dot += ((float) $a[$i]) * ((float) $b[$i]);
        }

        return $dot;
    }
}
