<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecommendationTargetType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecommendationCache extends Model
{
    use HasFactory;

    protected $table = 'recommendation_cache';

    protected $fillable = [
        'student_profile_id',
        'target_type',
        'target_id',
        'company_id',
        'fit_score',
        'sub_scores',
        'hard_constraints',
        'explanations',
        'profile_fingerprint',
        'target_fingerprint',
        'computed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'target_type' => RecommendationTargetType::class,
            'fit_score' => 'decimal:2',
            'sub_scores' => 'array',
            'hard_constraints' => 'array',
            'explanations' => 'array',
            'computed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
