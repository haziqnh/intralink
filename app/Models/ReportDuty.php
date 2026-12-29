<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportDuty extends Model
{
    use HasFactory;

    protected $fillable = [
        'placement_id',
        'student_practical_address',
        'student_state',
        'student_city',
        'student_postcode',
        'student_contact_no',
        'student_report_duty_date',
        'proof_document_id',
        'student_submitted_at',
        'chr_main_office_confirmed',
        'chr_site_address_different',
        'chr_actual_location_address',
        'chr_actual_state',
        'chr_actual_city',
        'chr_actual_postcode',
        'chr_company_branch',
        'chr_assigned_csv_contact_id',
        'chr_submitted_by',
        'chr_submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'student_report_duty_date' => 'date',
            'student_submitted_at' => 'datetime',
            'chr_main_office_confirmed' => 'boolean',
            'chr_site_address_different' => 'boolean',
            'chr_submitted_at' => 'datetime',
        ];
    }

    public function isDualSubmitted(): bool
    {
        return $this->student_submitted_at !== null && $this->chr_submitted_at !== null;
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function proofDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'proof_document_id');
    }

    public function assignedCsvContact(): BelongsTo
    {
        return $this->belongsTo(CompanyContact::class, 'chr_assigned_csv_contact_id');
    }

    public function chrSubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chr_submitted_by');
    }
}
