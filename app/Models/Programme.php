<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programme extends Model
{
    use HasFactory;

    protected $fillable = [
        'institute_id',
        'code',
        'name',
        'default_duration_weeks',
        'min_cgpa_override',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_duration_weeks' => 'integer',
            'min_cgpa_override' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    public function openings(): BelongsToMany
    {
        return $this->belongsToMany(InternshipOpening::class, 'opening_programme');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_programme');
    }

    public function alumniPlacements(): HasMany
    {
        return $this->hasMany(AlumniPlacement::class);
    }
}
