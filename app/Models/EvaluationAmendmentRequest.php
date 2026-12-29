<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AmendmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationAmendmentRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_id',
        'requested_by_user_id',
        'justification_reason',
        'status',
        'reviewed_by_user_id',
        'review_remark',
        'reviewed_at',
        'unlock_window_hours',
        'unlock_expires_at',
        'snapshot_before',
        'snapshot_after',
        'step_up_challenge_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => AmendmentStatus::class,
            'reviewed_at' => 'datetime',
            'unlock_window_hours' => 'integer',
            'unlock_expires_at' => 'datetime',
            'snapshot_before' => 'array',
            'snapshot_after' => 'array',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function stepUpChallenge(): BelongsTo
    {
        return $this->belongsTo(OtpChallenge::class, 'step_up_challenge_id');
    }
}
