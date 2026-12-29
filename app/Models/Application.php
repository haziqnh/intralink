<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AllowanceFrequency;
use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'semester_id',
        'student_profile_id',
        'company_id',
        'internship_opening_id',
        'contact_id',
        'reference_no',
        'duration_weeks',
        'status',
        'cover_letter_document_id',
        'hr_facilities_provided',
        'hr_accommodation_provided',
        'hr_allowance_amount',
        'hr_allowance_frequency',
        'hr_report_same_address',
        'hr_remarks',
        'student_response_deadline',
        'hr_responded_by',
        'hr_responded_at',
        'student_responded_at',
        'last_pic_notified_at',
        'pic_notify_count',
    ];

    protected function casts(): array
    {
        return [
            'duration_weeks' => 'integer',
            'status' => ApplicationStatus::class,
            'hr_facilities_provided' => 'boolean',
            'hr_accommodation_provided' => 'boolean',
            'hr_allowance_amount' => 'decimal:2',
            'hr_allowance_frequency' => AllowanceFrequency::class,
            'hr_report_same_address' => 'boolean',
            'student_response_deadline' => 'datetime',
            'hr_responded_at' => 'datetime',
            'student_responded_at' => 'datetime',
            'last_pic_notified_at' => 'datetime',
            'pic_notify_count' => 'integer',
        ];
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

    public function opening(): BelongsTo
    {
        return $this->belongsTo(InternshipOpening::class, 'internship_opening_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CompanyContact::class, 'contact_id');
    }

    public function coverLetterDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'cover_letter_document_id');
    }

    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class);
    }
}
