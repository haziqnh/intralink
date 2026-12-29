<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'category'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'student_skill')
            ->withPivot('proficiency_level');
    }

    public function openings(): BelongsToMany
    {
        return $this->belongsToMany(InternshipOpening::class, 'opening_skill')
            ->withPivot('is_required');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_skill');
    }
}
