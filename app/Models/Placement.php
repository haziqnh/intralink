<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlacementStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Placement extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'semester_id',
        'student_profile_id',
        'company_id',
        'hr_contact_id',
        'csv_contact_id',
        'usv_user_id',
        'status',
        'confirmed_by',
        'confirmed_at',
        'usv_assigned_by',
        'usv_assigned_at',
        'start_date',
        'end_date',
        'usv_report_mark',
        'usv_logbook_mark',
        'usv_presentation_mark',
        'usv_remarks',
        'final_mark',
        'final_grade',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlacementStatus::class,
            'confirmed_at' => 'datetime',
            'usv_assigned_at' => 'datetime',
            'start_date' => 'date',
            'end_date' => 'date',
            'usv_report_mark' => 'decimal:2',
            'usv_logbook_mark' => 'decimal:2',
            'usv_presentation_mark' => 'decimal:2',
            'final_mark' => 'decimal:2',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * Confirmed Decision #3: Hide CSV scores & qualitative remarks
     * from Students strictly until placements.status = GRADED.
     */
    public function isGraded(): bool
    {
        return $this->status === PlacementStatus::Graded;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function hrContact(): BelongsTo
    {
        return $this->belongsTo(CompanyContact::class, 'hr_contact_id');
    }

    public function csvContact(): BelongsTo
    {
        return $this->belongsTo(CompanyContact::class, 'csv_contact_id');
    }

    public function usv(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usv_user_id');
    }

    public function reportDuty(): HasOne
    {
        return $this->hasOne(ReportDuty::class);
    }

    public function logbookMonths(): HasMany
    {
        return $this->hasMany(LogbookMonth::class)->orderBy('month_number');
    }

    public function logbookEntries(): HasMany
    {
        return $this->hasMany(LogbookEntry::class)->orderBy('entry_date');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function presentation(): HasOne
    {
        return $this->hasOne(Presentation::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
