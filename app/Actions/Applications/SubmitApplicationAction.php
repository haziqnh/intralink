<?php

declare(strict_types=1);

namespace App\Actions\Applications;

use App\Actions\Companies\ProvisionApplicationPicAction;
use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Mail\ApplicationSubmittedToPicMail;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\InternshipOpening;
use App\Models\StudentProfile;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Documents\CoverLetterPdfService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SubmitApplicationAction
{
    public function __construct(
        private readonly CoverLetterPdfService $coverLetterPdfService,
        private readonly ProvisionApplicationPicAction $provisionPic,
        private readonly IssueExternalMagicLinkAction $issueMagicLink,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * @param  array{name: string, email: string, job_title: string, phone: string, pic_role: string}|null  $newPicData
     */
    public function execute(
        StudentProfile $student,
        Company $company,
        ?CompanyContact $contact = null,
        ?InternshipOpening $opening = null,
        ?array $newPicData = null,
    ): Application {
        $student->loadMissing(['programme', 'semester', 'user']);
        $semester = $student->semester;

        // Gate 1: Eligibility check (CGPA + briefing ATTEND or manual override)
        if (! $student->isEligibleForApplication()) {
            throw new DomainException('You are not eligible to apply yet. Ensure you meet the minimum CGPA and have attended the briefing session (or obtained Unit INTRA override).');
        }

        // Gate 2: Semester application open/close date window
        if (! $semester->isApplicationWindowOpen()) {
            throw new DomainException('The semester application window is currently closed.');
        }

        // Gate 3: Verified company
        if (! $company->isVerified()) {
            throw new DomainException('This company is not yet verified by Unit INTRA and cannot receive applications.');
        }

        // Resolve contact: either student-entered new PIC (auto-provisioned) or existing verified contact
        if ($newPicData !== null) {
            $contact = $this->provisionPic->execute($company, $student->user, $newPicData);
        } elseif (! $contact || $contact->company_id !== $company->id || ! $contact->isVerifiedAndActive()) {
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

        // Generate ECITIE2 Cover Letter PDF (encrypted at rest on private disk)
        $this->coverLetterPdfService->generateAndAttach($application);
        $pdfBytes = $this->coverLetterPdfService->streamBytes($application);

        // Issue signed Zero-Trust magic link for PIC & send formal application email with PDF attachment
        $contact->loadMissing('user');
        if ($contact->user && $contact->user->is_external) {
            $roleScope = $contact->user->hasRole(UserRole::CompanyHr->value, 'external')
                ? UserRole::CompanyHr
                : UserRole::CompanySupervisor;

            $issued = $this->issueMagicLink->execute(
                contact: $contact,
                roleScope: $roleScope,
                actionScope: 'APPLICATION_REVIEW',
                issuedBy: $student->user,
                sendDefaultMail: false,
            );

            $application->loadMissing(['studentProfile.user', 'studentProfile.programme', 'company', 'contact', 'semester', 'opening']);

            Mail::to($contact->user->email)->send(new ApplicationSubmittedToPicMail(
                application: $application,
                signedUrl: $issued['signed_url'],
                ttlMinutes: (int) config('intralink.security.external_token_ttl_minutes', 15),
                coverLetterPdfBytes: $pdfBytes,
                isReminder: false,
            ));

            $application->forceFill(['last_pic_notified_at' => now()])->save();
        }

        $this->audit->record(
            eventType: 'application.submitted',
            subjectType: 'Application',
            subjectId: $application->id,
            after: [
                'reference_no' => $application->reference_no,
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'internship_opening_id' => $opening?->id,
                'status' => ApplicationStatus::Submitted->value,
            ],
            actor: $student->user,
        );

        return $application->refresh();
    }
}
