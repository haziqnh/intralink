<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;
use Smalot\PdfParser\Parser;

class PolicyTextExtractor
{
    public function extractFromPath(string $absolutePath, string $extension): string
    {
        $ext = strtolower(ltrim($extension, '.'));

        if ($ext === 'pdf') {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $text = $pdf->getText();
        } elseif (in_array($ext, ['txt', 'md'], true)) {
            $text = (string) file_get_contents($absolutePath);
        } else {
            throw new RuntimeException("Unsupported policy file extension: .{$ext}");
        }

        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }

        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }
}
