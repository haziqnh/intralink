<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'programme_id',
        'semester_id',
        'student_id_no',
        'nric_encrypted',
        'nric_last4',
        'nric_blind_index',
        'cgpa',
        'phone',
        'preferred_states',
        'preferred_cities',
        'preferred_work_modes',
        'career_interests',
        'profile_embedding',
        'embedding_model',
        'embedding_updated_at',
        'briefing_attended',
        'eligibility_override',
        'eligibility_override_remark',
        'eligibility_overridden_by',
        'eligibility_overridden_at',
    ];

    protected $hidden = [
        'nric_encrypted',
        'nric_blind_index',
    ];

    protected function casts(): array
    {
        return [
            'nric_encrypted' => 'encrypted',
            'cgpa' => 'decimal:2',
            'preferred_states' => 'array',
            'preferred_cities' => 'array',
            'preferred_work_modes' => 'array',
            'profile_embedding' => 'array',
            'embedding_updated_at' => 'datetime',
            'briefing_attended' => 'boolean',
            'eligibility_override' => 'boolean',
            'eligibility_overridden_at' => 'datetime',
        ];
    }

    public function getMaskedNricAttribute(): string
    {
        return '******-**-'.$this->nric_last4;
    }

    public function getNricAttribute(): ?string
    {
        return $this->nric_encrypted;
    }

    public function isEligibleForApplication(): bool
    {
        if ($this->eligibility_override) {
            return true;
        }

        $minCgpa = (float) ($this->programme->min_cgpa_override ?? $this->semester->min_cgpa);

        return $this->briefing_attended && (float) $this->cgpa >= $minCgpa;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function overriddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eligibility_overridden_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'student_skill')
            ->withPivot('proficiency_level');
    }

    public function briefingAttendances(): HasMany
    {
        return $this->hasMany(BriefingAttendance::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    public function recommendationCaches(): HasMany
    {
        return $this->hasMany(RecommendationCache::class);
    }
}
