<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PolicyDocumentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PolicyDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'source_type',
        'document_id',
        'raw_content',
        'version',
        'status',
        'chunk_count',
        'uploaded_by',
        'last_indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PolicyDocumentStatus::class,
            'chunk_count' => 'integer',
            'last_indexed_at' => 'datetime',
        ];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(PolicyChunk::class)->orderBy('chunk_index');
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
