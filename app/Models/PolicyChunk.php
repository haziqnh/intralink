<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_document_id',
        'chunk_index',
        'section_heading',
        'content',
        'token_estimate',
        'embedding',
        'embedding_model',
        'content_hash',
    ];

    protected function casts(): array
    {
        return [
            'chunk_index' => 'integer',
            'token_estimate' => 'integer',
            'embedding' => 'array',
        ];
    }

    public function policyDocument(): BelongsTo
    {
        return $this->belongsTo(PolicyDocument::class);
    }
}
