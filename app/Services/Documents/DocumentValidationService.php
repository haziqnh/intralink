<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentCategory;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class DocumentValidationService
{
    /**
     * Validates MIME (via finfo), extension allowlist, size limit, and binary magic bytes.
     *
     * @return array{mime_type: string, extension: string, safe_filename: string, size_bytes: int}
     */
    public function validateUploadedFile(UploadedFile $file, DocumentCategory $category): array
    {
        $rules = config('intralink.uploads.'.$category->value);
        if (! is_array($rules)) {
            throw new InvalidArgumentException("No upload policy configured for {$category->value}.");
        }

        $path = $file->getRealPath();
        if (! $path || ! is_file($path)) {
            throw new InvalidArgumentException('Uploaded file is unreadable.');
        }

        $size = (int) filesize($path);
        if ($size <= 0 || $size > $rules['max_bytes']) {
            $maxMb = round($rules['max_bytes'] / (1024 * 1024), 1);
            throw new InvalidArgumentException("File size must be between 1 byte and {$maxMb} MB.");
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $rules['extensions'], true)) {
            throw new InvalidArgumentException("File extension '.{$ext}' is not allowed for {$category->value}.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($path);

        if (! in_array($detectedMime, $rules['mimes'], true)) {
            throw new InvalidArgumentException("Detected MIME type '{$detectedMime}' is not permitted for {$category->value}.");
        }

        if ($detectedMime === 'application/pdf') {
            $handle = fopen($path, 'rb');
            $header = $handle ? (string) fread($handle, 5) : '';
            if ($handle) {
                fclose($handle);
            }
            if ($header !== '%PDF-') {
                throw new InvalidArgumentException('Invalid PDF structure (missing %PDF- magic header).');
            }
        }

        if (in_array($detectedMime, ['image/png', 'image/jpeg'], true)) {
            if (@getimagesize($path) === false) {
                throw new InvalidArgumentException('Invalid image binary payload.');
            }
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file->getClientOriginalName())) ?: ('document.'.$ext);

        return [
            'mime_type' => $detectedMime,
            'extension' => $ext,
            'safe_filename' => mb_substr($safeName, 0, 200),
            'size_bytes' => $size,
        ];
    }

    public function sanitizeFilename(string $filename): string
    {
        return mb_substr(preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename)) ?: 'document.bin', 0, 200);
    }
}
