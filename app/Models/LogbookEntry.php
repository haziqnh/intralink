<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\ImmutableRecordException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'placement_id',
        'logbook_month_id',
        'entry_date',
        'title',
        'task_description',
        'activities_produced',
        'comments_conclusion',
        'attachment_document_id',
        'ai_assisted',
        'ai_metadata',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'ai_assisted' => 'boolean',
            'ai_metadata' => 'array',
            'is_locked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $entry): void {
            if ($entry->getOriginal('is_locked') === true) {
                throw new ImmutableRecordException('This daily logbook entry is locked after Company Supervisor acknowledgement.');
            }
        });

        static::deleting(function (self $entry): void {
            if ($entry->is_locked) {
                throw new ImmutableRecordException('This daily logbook entry is locked and cannot be deleted.');
            }
        });
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function month(): BelongsTo
    {
        return $this->belongsTo(LogbookMonth::class, 'logbook_month_id');
    }

    public function attachmentDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'attachment_document_id');
    }
}
