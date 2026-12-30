<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust;

use App\Actions\Applications\RespondToApplicationAction;
use App\Actions\Evaluations\RequestEvaluationAmendmentAction;
use App\Actions\Evaluations\SubmitEvaluationAction;
use App\Actions\ZeroTrust\VerifyStepUpOtpAction;
use App\Enums\ApplicationStatus;
use App\Enums\OtpPurpose;
use App\Models\Application;
use App\Models\Evaluation;
use App\Models\ExternalSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\Gate;

class PendingStepUpActionService
{
    public const SESSION_KEY = 'external_pending_step_up_action';

    public function __construct(
        private readonly RespondToApplicationAction $respondToApplication,
        private readonly SubmitEvaluationAction $submitEvaluation,
        private readonly RequestEvaluationAmendmentAction $requestAmendment,
        private readonly VerifyStepUpOtpAction $stepUp,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function store(
        OtpPurpose $purpose,
        string $type,
        array $payload,
        string $returnTo,
        string $summary,
        int $ttlMinutes = 10,
    ): void {
        request()->session()->put(self::SESSION_KEY, [
            'purpose' => $purpose->value,
            'type' => $type,
            'payload' => $payload,
            'return_to' => $returnTo,
            'summary' => $summary,
            'expires_at' => CarbonImmutable::now()->addMinutes($ttlMinutes)->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getForPurpose(OtpPurpose $purpose): ?array
    {
        $pending = request()->session()->get(self::SESSION_KEY);
        if (! is_array($pending)) {
            return null;
        }

        if (($pending['purpose'] ?? null) !== $purpose->value) {
            return null;
        }

        $expiresAt = isset($pending['expires_at']) ? CarbonImmutable::parse((string) $pending['expires_at']) : null;
        if (! $expiresAt || $expiresAt->isPast()) {
            $this->clear();

            return null;
        }

        return $pending;
    }

    public function clear(): void
    {
        request()->session()->forget(self::SESSION_KEY);
    }

    /**
     * Executes the pending action immediately after Step-Up OTP verification.
     *
     * @return array{title: string, body: string, color: string}|null
     */
    public function executeIfMatches(OtpPurpose $purpose, ExternalSession $session, User $user): ?array
    {
        $pending = $this->getForPurpose($purpose);
        if ($pending === null) {
            return null;
        }

        $type = (string) ($pending['type'] ?? '');
        $payload = (array) ($pending['payload'] ?? []);

        try {
            return match ($type) {
                'application_response' => $this->executeApplicationResponse($payload, $session, $user),
                'evaluation_submit' => $this->executeEvaluationSubmit($payload, $session, $user),
                'evaluation_amendment' => $this->executeEvaluationAmendment($payload, $session, $user),
                default => null,
            };
        } finally {
            $this->clear();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{title: string, body: string, color: string}
     */
    private function executeApplicationResponse(array $payload, ExternalSession $session, User $user): array
    {
        $application = Application::query()->findOrFail((int) $payload['application_id']);
        Gate::forUser($user)->authorize('respondAsPic', $application);

        $decision = ApplicationStatus::from((string) $payload['decision']);
        $data = (array) ($payload['data'] ?? []);

        $updated = $this->respondToApplication->execute($application, $user, $decision, $data);
        $this->stepUp->consumeStepUp($session);

        if ($decision === ApplicationStatus::Offered) {
            return [
                'title' => 'Offer Submitted',
                'body' => "Step-Up OTP verified and placement offer sent for {$updated->reference_no}.",
                'color' => 'success',
            ];
        }

        return [
            'title' => 'Application Rejected',
            'body' => "Step-Up OTP verified and application {$updated->reference_no} rejected.",
            'color' => 'warning',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{title: string, body: string, color: string}
     */
    private function executeEvaluationSubmit(array $payload, ExternalSession $session, User $user): array
    {
        $evaluation = Evaluation::query()->with('placement')->findOrFail((int) $payload['evaluation_id']);
        if ($evaluation->placement->csv_contact_id !== $session->contact_id) {
            throw new DomainException('You are not authorized to submit this evaluation.');
        }

        $this->submitEvaluation->execute(
            evaluation: $evaluation,
            csvUser: $user,
            session: $session,
            scoresByRubricId: (array) ($payload['scores'] ?? []),
            supervisorRemark: (string) ($payload['supervisor_remark'] ?? ''),
            recommendationImprovement: (string) ($payload['recommendation_improvement'] ?? ''),
        );

        return [
            'title' => 'Evaluation Submitted & Locked',
            'body' => "Step-Up OTP verified and {$evaluation->eval_type->value} has been permanently locked.",
            'color' => 'success',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{title: string, body: string, color: string}
     */
    private function executeEvaluationAmendment(array $payload, ExternalSession $session, User $user): array
    {
        $evaluation = Evaluation::query()->with('placement')->findOrFail((int) $payload['evaluation_id']);
        if ($evaluation->placement->csv_contact_id !== $session->contact_id) {
            throw new DomainException('You are not authorized to request an amendment for this evaluation.');
        }

        $this->requestAmendment->execute(
            evaluation: $evaluation,
            csvUser: $user,
            session: $session,
            reason: (string) ($payload['justification_reason'] ?? ''),
        );

        return [
            'title' => 'Amendment Request Submitted',
            'body' => "Step-Up OTP verified and unlock request for {$evaluation->eval_type->value} sent to Unit INTRA.",
            'color' => 'success',
        ];
    }
}
