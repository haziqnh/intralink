<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;

class RequestVisitorMagicLinkAction
{
    public function __construct(
        private readonly IssueExternalMagicLinkAction $issueMagicLink,
        private readonly HashChainedAuditService $audit,
    ) {}

    /**
     * Dispatches a fresh 15-min signed Magic Link if the submitted email belongs
     * to an active, verified external [CHR]/[CSV] account on a verified company.
     * Callers MUST return a generic anti-enumeration message regardless of return value.
     */
    public function execute(string $email, ?string $ipAddress = null): bool
    {
        $normalized = strtolower(trim($email));
        if ($normalized === '' || ! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $user = User::query()
            ->where('email', $normalized)
            ->where('is_external', true)
            ->where('status', UserStatus::Active->value)
            ->first();

        if (! $user) {
            return false;
        }

        $contact = $user->companyContacts()
            ->with('company')
            ->where('is_active', true)
            ->where('verification_status', VerificationStatus::Verified->value)
            ->whereHas('company', fn ($q) => $q->where('verification_status', VerificationStatus::Verified->value))
            ->first();

        if (! $contact) {
            return false;
        }

        if ($user->hasRole(UserRole::CompanyHr->value, 'external')) {
            $roleScope = UserRole::CompanyHr;
        } elseif ($user->hasRole(UserRole::CompanySupervisor->value, 'external')) {
            $roleScope = UserRole::CompanySupervisor;
        } else {
            return false;
        }

        $issued = $this->issueMagicLink->execute(
            contact: $contact,
            roleScope: $roleScope,
            actionScope: 'SELF_SERVICE_RECOVERY',
            issuedBy: $user,
            sendDefaultMail: true,
        );

        $this->audit->record(
            eventType: 'external_token.self_service_requested',
            subjectType: 'ExternalAccessToken',
            subjectId: $issued['token']->id,
            after: [
                'token_uuid' => $issued['token']->uuid,
                'company_id' => $contact->company_id,
                'contact_id' => $contact->id,
                'role_scope' => $roleScope->value,
            ],
            actor: $user,
            actorIp: $ipAddress,
        );

        return true;
    }
}
