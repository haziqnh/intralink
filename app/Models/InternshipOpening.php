<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AllowanceFrequency;
use App\Enums\OpeningStatus;
use App\Enums\WorkMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternshipOpening extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'semester_id',
        'title',
        'description',
        'min_cgpa',
        'allowance_myr',
        'allowance_frequency',
        'accommodation_provided',
        'facilities_provided',
        'work_mode',
        'city',
        'state',
        'postcode',
        'quota_total',
        'quota_filled',
        'status',
        'requirements_embedding',
        'embedding_model',
        'embedding_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'min_cgpa' => 'decimal:2',
            'allowance_myr' => 'decimal:2',
            'allowance_frequency' => AllowanceFrequency::class,
            'accommodation_provided' => 'boolean',
            'facilities_provided' => 'boolean',
            'work_mode' => WorkMode::class,
            'quota_total' => 'integer',
            'quota_filled' => 'integer',
            'status' => OpeningStatus::class,
            'requirements_embedding' => 'array',
            'embedding_updated_at' => 'datetime',
        ];
    }

    public function hasRemainingQuota(): bool
    {
        return $this->status === OpeningStatus::Open && $this->quota_filled < $this->quota_total;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(Programme::class, 'opening_programme');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'opening_skill')
            ->withPivot('is_required');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
