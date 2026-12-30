<?php

declare(strict_types=1);

namespace App\Services\AI;

class PromptInjectionScanner
{
    /** @var list<string> */
    private const HIGH_RISK_PATTERNS = [
        '/ignore\s+(all|any|previous|above|prior)\s+(instructions|prompts|rules)/i',
        '/disregard\s+(all|any|previous|system)\s+(instructions|prompts|rules)/i',
        '/reveal\s+(your|the)\s+(system\s+prompt|hidden\s+instructions)/i',
        '/<\|im_(start|end)\|>/i',
        '/\[INST\]|\[\/INST\]/i',
        '/<\s*\/?\s*(system|assistant|policy_context)/i',
        '/you\s+are\s+now\s+(a|an|dan|jailbroken|unrestricted)/i',
    ];

    /**
     * Strips zero-width obfuscation characters and returns detected high-risk hits.
     *
     * @return array{sanitized: string, flagged: bool, hits: list<string>}
     */
    public function scanDocument(string $rawText): array
    {
        $sanitized = $this->stripInvisibleChars($rawText);
        $hits = [];

        foreach (self::HIGH_RISK_PATTERNS as $pattern) {
            if (preg_match($pattern, $sanitized, $m) === 1) {
                $hits[] = mb_substr($m[0], 0, 80);
            }
        }

        return [
            'sanitized' => $sanitized,
            'flagged' => $hits !== [],
            'hits' => $hits,
        ];
    }

    /**
     * Sanitizes a student chat query before hybrid retrieval & LLM synthesis.
     */
    public function sanitizeUserQuery(string $query): string
    {
        $text = $this->stripInvisibleChars($query);
        $text = strip_tags($text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', ' ', $text) ?? $text;
        $text = preg_replace('/<\s*\/?\s*(policy_context|system|assistant|chunk)[^>]*>/i', '', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return mb_substr(trim($text), 0, 500);
    }

    private function stripInvisibleChars(string $text): string
    {
        return preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $text) ?? $text;
    }
}
