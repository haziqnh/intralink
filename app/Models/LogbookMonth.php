<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LogbookMonthStatus;
use App\Exceptions\ImmutableRecordException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogbookMonth extends Model
{
    use HasFactory;

    protected $fillable = [
        'placement_id',
        'month_number',
        'start_date',
        'end_date',
        'title',
        'student_remarks',
        'ai_summary_assisted',
        'status',
        'submitted_at',
        'csv_acknowledged_by',
        'csv_acknowledged_at',
        'csv_remarks',
        'usv_reviewed_by',
        'usv_reviewed_at',
        'usv_remarks',
    ];

    protected function casts(): array
    {
        return [
            'month_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'ai_summary_assisted' => 'boolean',
            'status' => LogbookMonthStatus::class,
            'submitted_at' => 'datetime',
            'csv_acknowledged_at' => 'datetime',
            'usv_reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $month): void {
            if ($month->status === LogbookMonthStatus::AcknowledgedLocked) {
                throw new ImmutableRecordException('Acknowledged monthly logbook summaries cannot be deleted.');
            }
        });
    }

    public function isLocked(): bool
    {
        return $this->status === LogbookMonthStatus::AcknowledgedLocked;
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LogbookEntry::class)->orderBy('entry_date');
    }

    public function csvAcknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'csv_acknowledged_by');
    }

    public function usvReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usv_reviewed_by');
    }
}
