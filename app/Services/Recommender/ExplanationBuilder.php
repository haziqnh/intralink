<?php

declare(strict_types=1);

namespace App\Services\Recommender;

class ExplanationBuilder
{
    /**
     * Generates deterministic, zero-hallucination human-readable explanation bullets
     * using strictly generic university/programme labels.
     *
     * @param  array<string, mixed>  $student
     * @param  array<string, mixed>  $target
     * @param  array<string, mixed>  $calcResult
     * @return list<string>
     */
    public function build(array $student, array $target, array $calcResult): array
    {
        $stats = $calcResult['stats'];
        $bullets = [];
        $shortCode = config('intralink.university_short_code', 'UTN');

        // Programme
        $bullets[] = match ($stats['prog_match_type']) {
            'exact' => "Exact programme match for {$student['programme_name']}.",
            'institute' => "Same institute match — open to allied programmes within your institute.",
            'any' => 'Open to all programmes.',
            default => "Programme preference mismatch — check target requirements before applying.",
        };

        // CGPA
        if ($stats['cgpa_below']) {
            $bullets[] = sprintf('Warning: Below minimum CGPA %.2f (your CGPA is %.2f).', $stats['min_cgpa'], $stats['student_cgpa']);
        } else {
            $bullets[] = sprintf('Exceeds minimum CGPA requirement (%.2f vs %.2f min).', $stats['student_cgpa'], $stats['min_cgpa']);
        }

        // Skills
        if ($stats['total_skills'] > 0) {
            $matched = $stats['matched_skills'];
            $missing = $stats['missing_skills'];
            $msg = sprintf('Matches %d/%d skills', count($matched), $stats['total_skills']);
            if ($matched !== []) {
                $msg .= ' ('.implode(', ', $matched).')';
            }
            if ($missing !== []) {
                $msg .= '; missing: '.implode(', ', $missing);
            }
            $bullets[] = $msg.'.';
        }

        // Alumni Signal
        if ($stats['alumni_n'] > 0) {
            $scopeText = $stats['alumni_scope'] === 'programme'
                ? "from {$student['programme_name']}"
                : 'across all programmes at this company';
            $convText = $stats['alumni_converted'] > 0
                ? " ({$stats['alumni_converted']} converted to full-time)"
                : '';
            $bullets[] = sprintf(
                'Historical track record: %d/%d past %s students %s completed placements here with a %.1f/5.0 alumni rating%s.',
                $stats['alumni_completed'],
                $stats['alumni_n'],
                $shortCode,
                $scopeText,
                (float) $stats['alumni_avg_rating'],
                $convText,
            );
        } else {
            $bullets[] = 'New partner company with no historical cohort placements yet (neutral prior applied).';
        }

        // Location & Work Mode
        $modeLabel = str_replace('_', '-', ucfirst(strtolower((string) ($target['work_mode'] ?? 'ON_SITE'))));
        $bullets[] = sprintf('Located in %s, %s (%s).', $target['city'], $target['state'], $modeLabel);

        // Fallback tag
        if (($target['target_type'] ?? '') === 'COMPANY_FALLBACK') {
            $bullets[] = 'General company profile match — this verified partner has no specific opening posted yet; you may submit a general INTRA application.';
        }

        if (! empty($calcResult['semantic_degraded'])) {
            $bullets[] = 'Deterministic Mode (AI offline or embeddings pending — weights renormalized across 5 non-semantic factors).';
        }

        return $bullets;
    }
}
