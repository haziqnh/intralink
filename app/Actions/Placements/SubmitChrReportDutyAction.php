<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\ContactCategory;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\CompanyContact;
use App\Models\Placement;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SubmitChrReportDutyAction
{
    public function __construct(
        private readonly ActivateIntraPlacementAction $activator,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $newCsvData
     */
    public function execute(
        Placement $placement,
        User $hrUser,
        array $data,
        ?CompanyContact $existingCsv = null,
        ?array $newCsvData = null
    ): Placement {
        Gate::forUser($hrUser)->authorize('submitChrReportDuty', $placement);

        if (! in_array($placement->status, [PlacementStatus::UsvAssigned, PlacementStatus::ReportDutyPartial], true)) {
            throw new DomainException("Company HR Report Duty cannot be submitted while placement status is {$placement->status->value}.");
        }

        $siteDiff = (bool) ($data['chr_site_address_different'] ?? false);
        if ($siteDiff) {
            foreach ([
                'chr_actual_location_address' => 'Actual site address',
                'chr_actual_state' => 'Actual site state',
                'chr_actual_city' => 'Actual site city',
                'chr_actual_postcode' => 'Actual site postcode',
            ] as $field => $label) {
                if (blank($data[$field] ?? null)) {
                    throw new InvalidArgumentException("{$label} is required when the practical site differs from the main office.");
                }
            }
        }

        if (! $existingCsv && $newCsvData === null) {
            throw new InvalidArgumentException('Please select an existing verified Company Supervisor [CSV] or propose a new [CSV] contact.');
        }

        if ($existingCsv) {
            if ($existingCsv->company_id !== $placement->company_id) {
                throw new DomainException('Selected Company Supervisor [CSV] does not belong to this placement company.');
            }

            $isCurrentPendingAssignment = $placement->reportDuty?->chr_assigned_csv_contact_id === $existingCsv->id
                && $existingCsv->verification_status === VerificationStatus::Pending;

            if (! $existingCsv->isVerifiedAndActive() && ! $isCurrentPendingAssignment) {
                throw new DomainException('Selected Company Supervisor [CSV] must be verified and active.');
            }

            if ($existingCsv->isVerifiedAndActive()) {
                $existingCsv->loadMissing('user');
                if (! $existingCsv->user?->is_external || ! $existingCsv->user->hasRole(UserRole::CompanySupervisor->value, 'external')) {
                    throw new DomainException('Selected contact does not hold the Company Supervisor [CSV] role.');
                }
            }
        }

        if (! $existingCsv && $newCsvData !== null) {
            $email = strtolower(trim((string) ($newCsvData['email'] ?? '')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Please provide a valid corporate email address for the proposed [CSV].');
            }

            foreach (['name' => 'Supervisor name', 'phone' => 'Supervisor phone'] as $field => $label) {
                if (blank($newCsvData[$field] ?? null)) {
                    throw new InvalidArgumentException("{$label} is required when proposing a new [CSV].");
                }
            }

            $this->assertAllowedExternalEmail($email);
        }

        DB::transaction(function () use ($placement, $hrUser, $data, $siteDiff, $existingCsv, $newCsvData): void {
            $csvContact = $existingCsv;
            $createdNewCsv = false;

            if (! $csvContact && $newCsvData !== null) {
                $email = strtolower(trim((string) $newCsvData['email']));

                $duplicate = CompanyContact::withTrashed()
                    ->where('company_id', $placement->company_id)
                    ->where('email', $email)
                    ->first();

                if ($duplicate) {
                    if ($duplicate->trashed()) {
                        throw new DomainException('This contact email has been deactivated for your company. Please select or propose another supervisor.');
                    }

                    if ($duplicate->verification_status === VerificationStatus::Rejected) {
                        throw new DomainException('This contact was previously rejected by Unit INTRA and cannot be assigned.');
                    }

                    if ($duplicate->isVerifiedAndActive()) {
                        throw new DomainException('A verified contact with this email already exists for your company. Please select them from the existing supervisor list.');
                    }

                    throw new DomainException('A contact with this email is already pending Unit INTRA verification.');
                }

                $csvContact = CompanyContact::query()->create([
                    'company_id' => $placement->company_id,
                    'user_id' => null,
                    'category' => ContactCategory::Training,
                    'pic_role' => 'CSV',
                    'name' => trim((string) $newCsvData['name']),
                    'job_title' => trim((string) ($newCsvData['job_title'] ?? 'Company Supervisor')) ?: 'Company Supervisor',
                    'phone' => trim((string) $newCsvData['phone']),
                    'email' => $email,
                    'is_active' => false,
                    'verification_status' => VerificationStatus::Pending,
                    'source' => 'HR',
                    'requires_intra_review' => true,
                    'requested_by_user_id' => $hrUser->id,
                ]);
                $createdNewCsv = true;
            }

            $duty = $placement->reportDuty()->firstOrCreate(['placement_id' => $placement->id]);
            $before = [
                'chr_submitted_at' => $duty->chr_submitted_at?->toIso8601String(),
                'chr_assigned_csv_contact_id' => $duty->chr_assigned_csv_contact_id,
                'chr_company_branch' => $duty->chr_company_branch,
            ];

            $duty->forceFill([
                'chr_main_office_confirmed' => (bool) ($data['chr_main_office_confirmed'] ?? true),
                'chr_site_address_different' => $siteDiff,
                'chr_actual_location_address' => $siteDiff ? trim((string) $data['chr_actual_location_address']) : null,
                'chr_actual_state' => $siteDiff ? trim((string) $data['chr_actual_state']) : null,
                'chr_actual_city' => $siteDiff ? trim((string) $data['chr_actual_city']) : null,
                'chr_actual_postcode' => $siteDiff ? trim((string) $data['chr_actual_postcode']) : null,
                'chr_company_branch' => filled($data['chr_company_branch'] ?? null) ? trim((string) $data['chr_company_branch']) : null,
                'chr_assigned_csv_contact_id' => $csvContact?->id,
                'chr_submitted_by' => $hrUser->id,
                'chr_submitted_at' => now(),
            ])->save();

            $this->audit->record(
                eventType: 'report_duty.chr_submitted',
                subjectType: 'ReportDuty',
                subjectId: $duty->id,
                before: $before,
                after: [
                    'placement_id' => $placement->id,
                    'chr_main_office_confirmed' => $duty->chr_main_office_confirmed,
                    'chr_site_address_different' => $duty->chr_site_address_different,
                    'chr_company_branch' => $duty->chr_company_branch,
                    'chr_assigned_csv_contact_id' => $csvContact?->id,
                    'csv_verification_status' => $csvContact?->verification_status?->value,
                    'new_csv_proposed' => $createdNewCsv,
                ],
                actor: $hrUser,
            );
        });

        return $this->activator->tryActivate($placement, $hrUser);
    }

    private function assertAllowedExternalEmail(string $email): void
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);
        $blockedDomains = array_map(
            'strtolower',
            (array) config('intralink.security.blocked_external_email_domains', ['utn.test', 'student.utn.test'])
        );

        if ($domain === '' || in_array($domain, $blockedDomains, true)) {
            throw new DomainException('University/student email addresses cannot be used as a Company Supervisor [CSV].');
        }

        $internalExists = User::query()
            ->where('email', $email)
            ->where('is_external', false)
            ->exists();

        if ($internalExists) {
            throw new DomainException('This email address belongs to an internal university account and cannot be used as a Company Supervisor [CSV].');
        }
    }
}
