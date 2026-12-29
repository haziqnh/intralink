<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BriefingAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'briefing_session_id',
        'student_profile_id',
        'status',
        'timed_in_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'timed_in_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(BriefingSession::class, 'briefing_session_id');
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }
}
