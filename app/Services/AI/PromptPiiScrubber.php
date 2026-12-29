<?php

declare(strict_types=1);

namespace App\Services\AI;

class PromptPiiScrubber
{
    /**
     * Strips Malaysian NRIC, phone numbers, email addresses, and UTN student IDs
     * prior to sending text to any LLM (local Ollama or optional Gemini fallback).
     */
    public function scrub(string $input): string
    {
        $text = $input;

        // Malaysian NRIC (with or without dashes)
        $text = preg_replace('/\b\d{6}-?\d{2}-?\d{4}\b/', '[NRIC_REDACTED]', $text) ?? $text;

        // Email addresses
        $text = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[EMAIL_REDACTED]', $text) ?? $text;

        // Malaysian mobile/landline phone numbers
        $text = preg_replace('/\b(?:\+?60|0)1\d[-.\s]?\d{3,4}[-.\s]?\d{4}\b/', '[PHONE_REDACTED]', $text) ?? $text;

        // Generic UTN Student ID format
        $text = preg_replace('/\bUTN\d{6,12}\b/i', '[STUDENT_ID_REDACTED]', $text) ?? $text;

        return trim($text);
    }
}
