<?php

declare(strict_types=1);

namespace App\Actions\Applications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\InternshipOpening;
use App\Models\StudentProfile;
use App\Services\Documents\CoverLetterPdfService;
use DomainException;
use Illuminate\Support\Facades\DB;

class SubmitApplicationAction
{
    public function __construct(
        private readonly CoverLetterPdfService $coverLetterPdfService
    ) {}

    public function execute(
        StudentProfile $student,
        Company $company,
        CompanyContact $contact,
        ?InternshipOpening $opening = null
    ): Application {
        $student->loadMissing(['programme', 'semester']);
        $semester = $student->semester;

        // Gate 1: Eligibility check (CGPA + briefing ATTEND or manual override)
        if (! $student->isEligibleForApplication()) {
            throw new DomainException('You are not eligible to apply yet. Ensure you meet the minimum CGPA and have attended the briefing session (or obtained Unit INTRA override).');
        }

        // Gate 2: Semester application open/close date window
        if (! $semester->isApplicationWindowOpen()) {
            throw new DomainException('The semester application window is currently closed.');
        }

        // Gate 3: Verified company & active verified contact person
        if (! $company->isVerified()) {
            throw new DomainException('This company is not yet verified by Unit INTRA and cannot receive applications.');
        }

        if ($contact->company_id !== $company->id || ! $contact->isVerifiedAndActive()) {
            throw new DomainException('The selected contact person is pending verification or inactive.');
        }

        $application = DB::transaction(function () use ($student, $semester, $company, $contact, $opening): Application {
            // Check if student already has an accepted offer or placement this semester
            $hasAcceptedOrPlacement = Application::query()
                ->where('student_profile_id', $student->id)
                ->where('semester_id', $semester->id)
                ->where('status', ApplicationStatus::AcceptedByStudent->value)
                ->lockForUpdate()
                ->exists();

            if ($hasAcceptedOrPlacement) {
                throw new DomainException('You have already accepted an offer for this semester.');
            }

            // Enforce max active applications (default: 3)
            $activeCount = Application::query()
                ->where('student_profile_id', $student->id)
                ->where('semester_id', $semester->id)
                ->whereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::Offered->value])
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $semester->max_active_applications) {
                throw new DomainException("Maximum active applications ({$semester->max_active_applications}) reached for this semester.");
            }

            // Prevent duplicate active general application to same company
            if ($opening === null) {
                $dupGeneral = Application::query()
                    ->where('student_profile_id', $student->id)
                    ->where('semester_id', $semester->id)
                    ->where('company_id', $company->id)
                    ->whereNull('internship_opening_id')
                    ->whereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::Offered->value])
                    ->exists();

                if ($dupGeneral) {
                    throw new DomainException('You already have an active general application to this company.');
                }
            } else {
                $lockedOpening = InternshipOpening::query()->lockForUpdate()->findOrFail($opening->id);
                if ($lockedOpening->company_id !== $company->id || ! $lockedOpening->hasRemainingQuota()) {
                    throw new DomainException('This internship opening is closed or has no remaining quota.');
                }
            }

            $seq = Application::query()->where('semester_id', $semester->id)->count() + 1;
            $shortCode = config('intralink.university_short_code');
            $refNo = sprintf('%s/INTRA/%s/%04d', $shortCode, $semester->code, $seq);

            while (Application::query()->where('reference_no', $refNo)->exists()) {
                $seq++;
                $refNo = sprintf('%s/INTRA/%s/%04d', $shortCode, $semester->code, $seq);
            }

            $durationWeeks = $student->programme->default_duration_weeks ?: $semester->default_duration_weeks;

            return Application::query()->create([
                'semester_id' => $semester->id,
                'student_profile_id' => $student->id,
                'company_id' => $company->id,
                'internship_opening_id' => $opening?->id,
                'contact_id' => $contact->id,
                'reference_no' => $refNo,
                'duration_weeks' => $durationWeeks,
                'status' => ApplicationStatus::Submitted,
            ]);
        });

        // Generate ECITIE2 Cover Letter PDF with PDPA-masked NRIC
        $this->coverLetterPdfService->generateAndAttach($application);

        return $application->refresh();
    }
}
