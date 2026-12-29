<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EvaluationStatus;
use App\Enums\EvaluationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'placement_id',
        'eval_type',
        'evaluator_user_id',
        'status',
        'total_score',
        'supervisor_remark',
        'recommendation_improvement',
        'submitted_at',
        'locked_at',
        'unlocked_until',
        'revision_count',
        'last_step_up_challenge_id',
        'usv_reviewed_by',
        'usv_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'eval_type' => EvaluationType::class,
            'status' => EvaluationStatus::class,
            'total_score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
            'unlocked_until' => 'datetime',
            'revision_count' => 'integer',
            'usv_reviewed_at' => 'datetime',
        ];
    }

    public function isEditableByCsv(): bool
    {
        if (in_array($this->status, [EvaluationStatus::NotStarted, EvaluationStatus::Draft], true)) {
            return true;
        }

        return $this->status === EvaluationStatus::UnlockedForRevision
            && $this->unlocked_until !== null
            && $this->unlocked_until->isFuture();
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EvaluationItem::class);
    }

    public function amendmentRequests(): HasMany
    {
        return $this->hasMany(EvaluationAmendmentRequest::class);
    }

    public function lastStepUpChallenge(): BelongsTo
    {
        return $this->belongsTo(OtpChallenge::class, 'last_step_up_challenge_id');
    }

    public function usvReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usv_reviewed_by');
    }
}
