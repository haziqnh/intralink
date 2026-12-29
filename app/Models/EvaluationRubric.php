<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EvaluationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationRubric extends Model
{
    use HasFactory;

    protected $fillable = [
        'semester_id',
        'eval_type',
        'section_code',
        'section_title',
        'criterion_code',
        'criterion_label',
        'description',
        'max_score',
        'weight_percent',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'eval_type' => EvaluationType::class,
            'max_score' => 'decimal:2',
            'weight_percent' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(EvaluationItem::class, 'rubric_id');
    }
}
