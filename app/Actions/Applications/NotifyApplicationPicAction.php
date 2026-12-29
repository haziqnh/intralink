<?php

declare(strict_types=1);

namespace App\Actions\Applications;

use App\Actions\ZeroTrust\IssueExternalMagicLinkAction;
use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Mail\ApplicationSubmittedToPicMail;
use App\Models\Application;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Documents\CoverLetterPdfService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Mail;

class NotifyApplicationPicAction
{
    public function __construct(
        private readonly CoverLetterPdfService $coverLetterPdfService,
        private readonly IssueExternalMagicLinkAction $issueMagicLink,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * @return array{cooldown_hours: int, max_reminders: int}
     */
    public static function policy(): array
    {
        $defaults = (array) config('intralink.defaults.pic_notify_policy', [
            'cooldown_hours' => 24,
            'max_reminders' => 3,
        ]);

        $stored = SystemSetting::getValue('applications.pic_notify_policy', $defaults);
        $merged = is_array($stored) ? array_merge($defaults, $stored) : $defaults;

        return [
            'cooldown_hours' => max(1, (int) ($merged['cooldown_hours'] ?? 24)),
            'max_reminders' => max(1, (int) ($merged['max_reminders'] ?? 3)),
        ];
    }

    /**
     * Computes live UI eligibility for the Student's "Notify PIC" button.
     *
     * @return array{can_notify: bool, reason: ?string, next_available_at: ?Carbon, remaining_reminders: int, max_reminders: int, cooldown_hours: int}
     */
    public static function availability(Application $application): array
    {
        $policy = self::policy();
        $cooldownHours = $policy['cooldown_hours'];
        $maxReminders = $policy['max_reminders'];
        $remaining = max(0, $maxReminders - (int) $application->pic_notify_count);

        if ($application->status !== ApplicationStatus::Submitted) {
            return [
                'can_notify' => false,
                'reason' => 'Only pending (SUBMITTED) applications can be reminded.',
                'next_available_at' => null,
                'remaining_reminders' => $remaining,
                'max_reminders' => $maxReminders,
                'cooldown_hours' => $cooldownHours,
            ];
        }

        if ($remaining <= 0) {
            return [
                'can_notify' => false,
                'reason' => "Maximum reminder limit ({$maxReminders}) reached.",
                'next_available_at' => null,
                'remaining_reminders' => 0,
                'max_reminders' => $maxReminders,
                'cooldown_hours' => $cooldownHours,
            ];
        }

        if ($application->last_pic_notified_at !== null) {
            $nextAt = $application->last_pic_notified_at->copy()->addHours($cooldownHours);
            if ($nextAt->isFuture()) {
                return [
                    'can_notify' => false,
                    'reason' => 'Cooldown active until '.$nextAt->timezone(config('intralink.display_timezone'))->format('d M Y, H:i'),
                    'next_available_at' => $nextAt,
                    'remaining_reminders' => $remaining,
                    'max_reminders' => $maxReminders,
                    'cooldown_hours' => $cooldownHours,
                ];
            }
        }

        return [
            'can_notify' => true,
            'reason' => null,
            'next_available_at' => null,
            'remaining_reminders' => $remaining,
            'max_reminders' => $maxReminders,
            'cooldown_hours' => $cooldownHours,
        ];
    }

    public function execute(Application $application, User $studentUser): Application
    {
        $application->loadMissing(['studentProfile.user', 'studentProfile.programme', 'company', 'contact.user', 'semester', 'opening']);

        if ($application->studentProfile->user_id !== $studentUser->id) {
            throw new DomainException('You are not authorized to notify the PIC for this application.');
        }

        $state = self::availability($application);
        if (! $state['can_notify']) {
            throw new DomainException((string) $state['reason']);
        }

        $contact = $application->contact;
        if (! $application->company->isVerified() || ! $contact->isVerifiedAndActive() || ! $contact->user) {
            throw new DomainException('The assigned PIC account is inactive or pending verification.');
        }

        $roleScope = $contact->user->hasRole(UserRole::CompanyHr->value, 'external')
            ? UserRole::CompanyHr
            : UserRole::CompanySupervisor;

        $issued = $this->issueMagicLink->execute(
            contact: $contact,
            roleScope: $roleScope,
            actionScope: 'APPLICATION_REVIEW',
            issuedBy: $studentUser,
            sendDefaultMail: false,
        );

        $pdfBytes = $this->coverLetterPdfService->streamBytes($application);

        Mail::to($contact->user->email)->send(new ApplicationSubmittedToPicMail(
            application: $application,
            signedUrl: $issued['signed_url'],
            ttlMinutes: (int) config('intralink.security.external_token_ttl_minutes', 15),
            coverLetterPdfBytes: $pdfBytes,
            isReminder: true,
        ));

        $application->forceFill([
            'last_pic_notified_at' => now(),
            'pic_notify_count' => (int) $application->pic_notify_count + 1,
        ])->save();

        $this->audit->record(
            eventType: 'application.pic_notified',
            subjectType: 'Application',
            subjectId: $application->id,
            after: [
                'reference_no' => $application->reference_no,
                'contact_id' => $contact->id,
                'pic_notify_count' => $application->pic_notify_count,
                'cooldown_hours' => $state['cooldown_hours'],
            ],
            actor: $studentUser,
        );

        return $application->refresh();
    }
}
