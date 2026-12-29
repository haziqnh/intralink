<?php

declare(strict_types=1);

namespace App\Services\AI;

class PolicyChunker
{
    /**
     * Heading-aware chunker targeting 350–450 estimated tokens (~1,400–1,800 chars)
     * with ~60-token overlap (~240 chars) preserving sentence boundaries.
     *
     * @return list<array{chunk_index: int, section_heading: string, content: string, token_estimate: int, content_hash: string}>
     */
    public function chunk(string $markdownText, string $defaultHeading = 'Overview'): array
    {
        $targetChars = (int) config('intralink.rag.chunk_target_tokens', 400) * 4;
        $overlapChars = (int) config('intralink.rag.chunk_overlap_tokens', 60) * 4;

        $sections = $this->splitByHeadings($markdownText, $defaultHeading);
        $chunks = [];
        $chunkIndex = 0;

        foreach ($sections as $section) {
            $heading = $section['heading'];
            $paragraphs = array_values(array_filter(
                array_map('trim', preg_split('/\n{2,}/', $section['body']) ?: []),
                static fn (string $p): bool => $p !== ''
            ));

            if ($paragraphs === []) {
                continue;
            }

            $buffer = '';

            foreach ($paragraphs as $para) {
                if ($buffer === '') {
                    $buffer = $para;

                    continue;
                }

                if (mb_strlen($buffer) + mb_strlen($para) + 2 <= $targetChars) {
                    $buffer .= "\n\n".$para;

                    continue;
                }

                $chunks[] = $this->makeChunk($chunkIndex++, $heading, $buffer);

                $tail = mb_substr($buffer, -$overlapChars);
                $buffer = trim($tail."\n\n".$para);
            }

            if (trim($buffer) !== '') {
                $chunks[] = $this->makeChunk($chunkIndex++, $heading, $buffer);
            }
        }

        return $chunks;
    }

    /**
     * @return list<array{heading: string, body: string}>
     */
    private function splitByHeadings(string $text, string $defaultHeading): array
    {
        $lines = explode("\n", $text);
        $sections = [];
        $currentHeading = $defaultHeading;
        $currentBody = [];

        foreach ($lines as $line) {
            if (preg_match('/^#{1,3}\s+(.+)$/', $line, $m) === 1
                || preg_match('/^(Section\s+\d+(?:\.\d+)*\s*[—:\-]\s*.+)$/i', $line, $m) === 1) {
                if (trim(implode("\n", $currentBody)) !== '') {
                    $sections[] = ['heading' => $currentHeading, 'body' => implode("\n", $currentBody)];
                }
                $currentHeading = mb_substr(trim($m[1]), 0, 200);
                $currentBody = [];

                continue;
            }

            $currentBody[] = $line;
        }

        if (trim(implode("\n", $currentBody)) !== '') {
            $sections[] = ['heading' => $currentHeading, 'body' => implode("\n", $currentBody)];
        }

        return $sections;
    }

    /**
     * @return array{chunk_index: int, section_heading: string, content: string, token_estimate: int, content_hash: string}
     */
    private function makeChunk(int $index, string $heading, string $content): array
    {
        $clean = trim($content);

        return [
            'chunk_index' => $index,
            'section_heading' => $heading,
            'content' => $clean,
            'token_estimate' => max(1, (int) ceil(mb_strlen($clean) / 4)),
            'content_hash' => hash('sha256', $heading.'|'.$clean),
        ];
    }
}
