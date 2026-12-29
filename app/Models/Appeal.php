<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppealStatus;
use App\Enums\AppealType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appeal extends Model
{
    use HasFactory;

    protected $fillable = [
        'semester_id',
        'student_profile_id',
        'placement_id',
        'appeal_type',
        'reason',
        'supporting_document_id',
        'status',
        'auto_override_applied',
        'reviewed_by',
        'review_remark',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'appeal_type' => AppealType::class,
            'status' => AppealStatus::class,
            'auto_override_applied' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function supportingDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'supporting_document_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
