<?php

declare(strict_types=1);

namespace App\Actions\ZeroTrust;

use App\Enums\ExternalTokenStatus;
use App\Enums\UserRole;
use App\Mail\ExternalMagicLinkMail;
use App\Models\CompanyContact;
use App\Models\ExternalAccessToken;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class IssueExternalMagicLinkAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    /**
     * Issues a 256-bit opaque signed magic link (15-min TTL, single-use).
     * Stores ONLY SHA-256(raw_token) in DB — never plaintext tokens or passwords.
     *
     * @param  list<int>|null  $placementScopeIds
     * @return array{token: ExternalAccessToken, signed_url: string}
     */
    public function execute(
        CompanyContact $contact,
        UserRole $roleScope,
        string $actionScope = 'PORTAL_ACCESS',
        ?array $placementScopeIds = null,
        ?User $issuedBy = null,
        bool $sendDefaultMail = true,
    ): array {
        $contact->loadMissing(['company', 'user']);

        if (! in_array($roleScope, [UserRole::CompanyHr, UserRole::CompanySupervisor], true)) {
            throw new DomainException('Magic links may only be issued for external [CHR] or [CSV] roles.');
        }

        if (! $contact->company->isVerified()) {
            throw new DomainException('Company must be VERIFIED before issuing an external magic link.');
        }

        if (! $contact->isVerifiedAndActive() || ! $contact->user || ! $contact->user->is_external) {
            throw new DomainException('Contact person is pending verification, inactive, or not linked to an external account.');
        }

        if (! $contact->user->hasRole($roleScope->value, 'external')) {
            throw new DomainException("Contact user does not hold required external role {$roleScope->value}.");
        }

        $ttlMinutes = (int) config('intralink.security.external_token_ttl_minutes', 15);
        $uuid = (string) Str::uuid();
        $rawToken = bin2hex(random_bytes(32)); // 256-bit CSPRNG opaque secret
        $tokenHash = hash('sha256', $rawToken);

        $accessToken = ExternalAccessToken::query()->create([
            'uuid' => $uuid,
            'user_id' => $contact->user->id,
            'company_id' => $contact->company_id,
            'contact_id' => $contact->id,
            'role_scope' => $roleScope->value,
            'placement_scope_ids' => $placementScopeIds,
            'action_scope' => $actionScope,
            'token_hash' => $tokenHash,
            'status' => ExternalTokenStatus::Issued,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'issued_by' => $issuedBy?->id,
            'issued_ip' => app()->runningInConsole() ? '127.0.0.1' : request()->ip(),
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'external.access.click',
            $accessToken->expires_at,
            ['uuid' => $uuid, 'token' => $rawToken]
        );

        if ($sendDefaultMail) {
            Mail::to($contact->user->email)->send(new ExternalMagicLinkMail(
                accessToken: $accessToken,
                signedUrl: $signedUrl,
                ttlMinutes: $ttlMinutes,
            ));
        }

        $this->audit->record(
            eventType: 'external_token.issued',
            subjectType: 'ExternalAccessToken',
            subjectId: $accessToken->id,
            after: [
                'token_uuid' => $uuid,
                'company_id' => $contact->company_id,
                'contact_id' => $contact->id,
                'role_scope' => $roleScope->value,
                'action_scope' => $actionScope,
                'expires_at' => $accessToken->expires_at->utc()->toIso8601String(),
            ],
            actor: $issuedBy,
        );

        return [
            'token' => $accessToken,
            'signed_url' => $signedUrl,
        ];
    }
}
