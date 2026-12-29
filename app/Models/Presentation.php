<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PresentationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presentation extends Model
{
    use HasFactory;

    protected $fillable = [
        'placement_id',
        'usv_user_id',
        'scheduled_at',
        'venue_or_link',
        'panel_members',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'status' => PresentationStatus::class,
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function usv(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usv_user_id');
    }
}
