<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'owner_user_id',
        'documentable_type',
        'documentable_id',
        'category',
        'version',
        'original_filename',
        'storage_path',
        'mime_type',
        'size_bytes',
        'sha256_plaintext',
        'encryption_algo',
        'encryption_iv',
        'encryption_tag',
        'wrapped_dek',
        'is_encrypted',
        'is_current',
    ];

    protected $hidden = [
        'storage_path',
        'wrapped_dek',
        'encryption_iv',
        'encryption_tag',
    ];

    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'version' => 'integer',
            'size_bytes' => 'integer',
            'is_encrypted' => 'boolean',
            'is_current' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
