<?php

declare(strict_types=1);

namespace App\Enums;

enum PolicyDocumentStatus: string
{
    case Active = 'ACTIVE';
    case Archived = 'ARCHIVED';
    case EmbeddingPending = 'EMBEDDING_PENDING';
    case EmbeddingFailed = 'EMBEDDING_FAILED';
}
