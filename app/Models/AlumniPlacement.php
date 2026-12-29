<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniPlacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'programme_id',
        'cohort_code',
        'anonymised_ref',
        'completion_status',
        'final_mark',
        'alumni_rating',
        'converted_to_fulltime',
        'remarks_summary',
    ];

    protected function casts(): array
    {
        return [
            'final_mark' => 'decimal:2',
            'alumni_rating' => 'decimal:1',
            'converted_to_fulltime' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
