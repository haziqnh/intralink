<?php

declare(strict_types=1);

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiHealthService
{
    public function isOllamaOnline(bool $fresh = false): bool
    {
        $key = 'ai:health:ollama_online';
        if ($fresh) {
            Cache::forget($key);
        }

        return (bool) Cache::remember($key, 15, function (): bool {
            $baseUrl = rtrim((string) config('ai.providers.ollama.url', 'http://127.0.0.1:11434'), '/');

            try {
                $response = Http::timeout(1.5)->get($baseUrl.'/api/tags');

                return $response->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    public function hasGeminiFallback(): bool
    {
        return (bool) config('ai.fallback.enabled', false)
            && filled(config('ai.providers.gemini.key'));
    }

    /**
     * Resolves active text provider: ollama -> gemini (if enabled) -> null (offline).
     */
    public function resolveTextProvider(): ?string
    {
        $preferred = (string) config('ai.default', 'ollama');

        if ($preferred === 'gemini' && filled(config('ai.providers.gemini.key'))) {
            return 'gemini';
        }

        if ($this->isOllamaOnline()) {
            return 'ollama';
        }

        if ($this->hasGeminiFallback()) {
            return (string) config('ai.fallback.provider', 'gemini');
        }

        return null;
    }

    /**
     * Resolves active embedding provider: ollama -> gemini (if enabled) -> null (offline).
     */
    public function resolveEmbeddingProvider(): ?string
    {
        $preferred = (string) config('ai.default_for_embeddings', 'ollama');

        if ($preferred === 'gemini' && filled(config('ai.providers.gemini.key'))) {
            return 'gemini';
        }

        if ($this->isOllamaOnline()) {
            return 'ollama';
        }

        if ($this->hasGeminiFallback()) {
            return (string) config('ai.fallback.provider', 'gemini');
        }

        return null;
    }

    public function modelTagForProvider(string $provider, int $dims = 768): string
    {
        $model = (string) config("ai.providers.{$provider}.models.embeddings.default", 'nomic-embed-text');

        return "{$provider}:{$model}:{$dims}";
    }

    public function chatModelForProvider(string $provider): string
    {
        return (string) config("ai.providers.{$provider}.models.text.default", 'qwen2.5:7b-instruct-q4_K_M');
    }
}
