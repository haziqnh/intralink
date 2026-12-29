<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Enums\WorkMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'parent_company_name',
        'name',
        'ssm_number',
        'nature_of_business',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postcode',
        'office_tel',
        'fax',
        'email',
        'website',
        'default_work_mode',
        'default_min_cgpa',
        'profile_summary',
        'profile_embedding',
        'embedding_model',
        'embedding_updated_at',
        'verification_status',
        'verification_remark',
        'requested_by_student_id',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'default_work_mode' => WorkMode::class,
            'default_min_cgpa' => 'decimal:2',
            'profile_embedding' => 'array',
            'embedding_updated_at' => 'datetime',
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CompanyContact::class);
    }

    public function openings(): HasMany
    {
        return $this->hasMany(InternshipOpening::class);
    }

    public function fallbackProgrammes(): BelongsToMany
    {
        return $this->belongsToMany(Programme::class, 'company_programme');
    }

    public function fallbackSkills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'company_skill');
    }

    public function alumniPlacements(): HasMany
    {
        return $this->hasMany(AlumniPlacement::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function requestedByStudent(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'requested_by_student_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
