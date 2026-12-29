<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Services\Audit\HashChainedAuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EncryptedDocumentService
{
    public const CHUNK_SIZE = 65536; // 64 KB chunks

    public function __construct(
        private readonly DocumentValidationService $validator,
        private readonly HashChainedAuditService $audit,
    ) {}

    public function storeUploadedFile(
        UploadedFile $file,
        int $ownerUserId,
        string $documentableType,
        int $documentableId,
        DocumentCategory $category,
        int $version = 1,
    ): Document {
        $meta = $this->validator->validateUploadedFile($file, $category);
        $bytes = (string) file_get_contents((string) $file->getRealPath());

        return $this->storeRawBytes(
            plaintext: $bytes,
            originalFilename: $meta['safe_filename'],
            mimeType: $meta['mime_type'],
            ownerUserId: $ownerUserId,
            documentableType: $documentableType,
            documentableId: $documentableId,
            category: $category,
            version: $version,
        );
    }

    /**
     * Encrypts plaintext bytes in 64 KB chunks using AES-256-GCM envelope encryption.
     * Each chunk receives a derived 96-bit nonce and AAD binding (uuid|chunkIndex|isFinal|sha256).
     */
    public function storeRawBytes(
        string $plaintext,
        string $originalFilename,
        string $mimeType,
        int $ownerUserId,
        string $documentableType,
        int $documentableId,
        DocumentCategory $category,
        int $version = 1,
    ): Document {
        $uuid = (string) Str::uuid();
        $sha256Plaintext = hash('sha256', $plaintext);
        $dek = random_bytes(32);
        $baseNonce = random_bytes(12);
        $wrappedDek = Crypt::encryptString(base64_encode($dek));

        $ciphertext = $this->encryptChunks($plaintext, $dek, $baseNonce, $uuid, $sha256Plaintext);
        $this->zeroize($dek);

        $path = $category->value.'/'.now()->format('Y/m').'/'.$uuid.'.enc';
        Storage::disk('private')->put($path, $ciphertext);

        $document = Document::query()->create([
            'uuid' => $uuid,
            'owner_user_id' => $ownerUserId,
            'documentable_type' => $documentableType,
            'documentable_id' => $documentableId,
            'category' => $category,
            'version' => $version,
            'original_filename' => $this->validator->sanitizeFilename($originalFilename),
            'storage_path' => $path,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($plaintext),
            'sha256_plaintext' => $sha256Plaintext,
            'encryption_algo' => 'AES-256-GCM',
            'encryption_iv' => base64_encode($baseNonce),
            'encryption_tag' => 'chunked-64k-aad-v1',
            'wrapped_dek' => $wrappedDek,
            'is_encrypted' => true,
            'is_current' => true,
        ]);

        $this->audit->record(
            eventType: 'document.uploaded',
            subjectType: 'Document',
            subjectId: $document->id,
            after: [
                'uuid' => $document->uuid,
                'category' => $category->value,
                'mime_type' => $mimeType,
                'size_bytes' => strlen($plaintext),
                'encryption_algo' => 'AES-256-GCM',
                'sha256_plaintext' => $sha256Plaintext,
            ],
        );

        return $document;
    }

    /**
     * Decrypts a document stored on the private disk and verifies every chunk's GCM tag + AAD.
     * Supports streaming via callback to keep memory footprint constant.
     *
     * @param  callable(string): void  $chunkConsumer
     */
    public function streamDecrypted(Document $document, callable $chunkConsumer): void
    {
        if (! Storage::disk('private')->exists($document->storage_path)) {
            throw new RuntimeException('Encrypted file is missing from private storage.');
        }

        $encoded = (string) Storage::disk('private')->get($document->storage_path);

        if (! $document->is_encrypted || $document->encryption_algo !== 'AES-256-GCM') {
            $chunkConsumer($encoded);

            return;
        }

        $dek = base64_decode(Crypt::decryptString((string) $document->wrapped_dek), true);
        $baseNonce = base64_decode((string) $document->encryption_iv, true);

        if ($dek === false || strlen($dek) !== 32 || $baseNonce === false || strlen($baseNonce) !== 12) {
            throw new RuntimeException('Invalid document encryption envelope metadata.');
        }

        try {
            $offset = 0;
            $totalLen = strlen($encoded);
            $chunkIndex = 0;
            $hashCtx = hash_init('sha256');

            while ($offset < $totalLen) {
                if ($offset + 20 > $totalLen) {
                    throw new RuntimeException('Encrypted file truncated (missing chunk header).');
                }

                $unpacked = unpack('Nlen', substr($encoded, $offset, 4));
                $cipherLen = (int) ($unpacked['len'] ?? 0);
                $tag = substr($encoded, $offset + 4, 16);
                $offset += 20;

                if ($cipherLen < 0 || $offset + $cipherLen > $totalLen) {
                    throw new RuntimeException('Encrypted file corrupted (invalid chunk length).');
                }

                $cipherChunk = substr($encoded, $offset, $cipherLen);
                $offset += $cipherLen;
                $isFinal = ($offset === $totalLen) ? '1' : '0';

                $chunkNonce = $this->deriveChunkNonce($baseNonce, $chunkIndex);
                $aad = "{$document->uuid}|{$chunkIndex}|{$isFinal}|{$document->sha256_plaintext}";

                $plaintext = openssl_decrypt(
                    $cipherChunk,
                    'aes-256-gcm',
                    $dek,
                    OPENSSL_RAW_DATA,
                    $chunkNonce,
                    $tag,
                    $aad
                );

                if ($plaintext === false) {
                    throw new RuntimeException("AES-256-GCM authentication tag verification failed at chunk {$chunkIndex}.");
                }

                hash_update($hashCtx, $plaintext);
                $chunkConsumer($plaintext);
                $chunkIndex++;
            }

            if (! hash_equals($document->sha256_plaintext, hash_final($hashCtx))) {
                throw new RuntimeException('Decrypted document SHA-256 integrity mismatch.');
            }
        } finally {
            $this->zeroize($dek);
        }
    }

    public function decryptToString(Document $document): string
    {
        $buffer = '';
        $this->streamDecrypted($document, function (string $chunk) use (&$buffer): void {
            $buffer .= $chunk;
        });

        return $buffer;
    }

    private function encryptChunks(string $plaintext, string $dek, string $baseNonce, string $uuid, string $sha256): string
    {
        $length = strlen($plaintext);
        $offset = 0;
        $chunkIndex = 0;
        $out = '';

        do {
            $slice = substr($plaintext, $offset, self::CHUNK_SIZE);
            $offset += strlen($slice);
            $isFinal = ($offset >= $length) ? '1' : '0';

            $chunkNonce = $this->deriveChunkNonce($baseNonce, $chunkIndex);
            $aad = "{$uuid}|{$chunkIndex}|{$isFinal}|{$sha256}";
            $tag = '';

            $cipherChunk = openssl_encrypt(
                $slice,
                'aes-256-gcm',
                $dek,
                OPENSSL_RAW_DATA,
                $chunkNonce,
                $tag,
                $aad,
                16
            );

            if ($cipherChunk === false || strlen($tag) !== 16) {
                throw new RuntimeException('AES-256-GCM encryption failed.');
            }

            $out .= pack('N', strlen($cipherChunk)).$tag.$cipherChunk;
            $chunkIndex++;
        } while ($offset < $length);

        return $out;
    }

    private function deriveChunkNonce(string $baseNonce, int $chunkIndex): string
    {
        return $baseNonce ^ pack('x4J', $chunkIndex);
    }

    private function zeroize(string &$secret): void
    {
        if (function_exists('sodium_memzero')) {
            sodium_memzero($secret);
        } else {
            $secret = str_repeat("\0", strlen($secret));
        }
    }
}
