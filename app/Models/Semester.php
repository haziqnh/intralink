<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'application_open_at',
        'application_close_at',
        'industrial_report_due_at',
        'eval1_open_at',
        'eval1_due_at',
        'eval2_open_at',
        'eval2_due_at',
        'max_active_applications',
        'min_cgpa',
        'default_duration_weeks',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'application_open_at' => 'datetime',
            'application_close_at' => 'datetime',
            'industrial_report_due_at' => 'datetime',
            'eval1_open_at' => 'datetime',
            'eval1_due_at' => 'datetime',
            'eval2_open_at' => 'datetime',
            'eval2_due_at' => 'datetime',
            'max_active_applications' => 'integer',
            'min_cgpa' => 'decimal:2',
            'default_duration_weeks' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isApplicationWindowOpen(): bool
    {
        return now()->between($this->application_open_at, $this->application_close_at);
    }

    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    public function briefingSessions(): HasMany
    {
        return $this->hasMany(BriefingSession::class);
    }

    public function internshipOpenings(): HasMany
    {
        return $this->hasMany(InternshipOpening::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function evaluationRubrics(): HasMany
    {
        return $this->hasMany(EvaluationRubric::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }
}
