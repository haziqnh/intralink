<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\ApplicationStatus;
use App\Enums\OpeningStatus;
use App\Enums\PlacementStatus;
use App\Models\Application;
use App\Models\InternshipOpening;
use App\Models\Placement;
use App\Models\ReportDuty;
use App\Models\User;
use App\Services\Audit\HashChainedAuditService;
use DomainException;
use Illuminate\Support\Facades\DB;

class ConfirmPlacementAction
{
    public function __construct(
        private readonly HashChainedAuditService $audit
    ) {}

    public function execute(Application $application, User $admin): Placement
    {
        return DB::transaction(function () use ($application, $admin): Placement {
            $lockedApp = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($lockedApp->status !== ApplicationStatus::AcceptedByStudent) {
                throw new DomainException('Only an ACCEPTED_BY_STUDENT application can be confirmed into a placement.');
            }

            if ($lockedApp->placement()->exists()) {
                throw new DomainException('A placement has already been confirmed for this application.');
            }

            if ($lockedApp->internship_opening_id !== null) {
                $opening = InternshipOpening::query()->lockForUpdate()->findOrFail($lockedApp->internship_opening_id);
                if ($opening->quota_filled >= $opening->quota_total) {
                    throw new DomainException('Opening quota is already full.');
                }
                $opening->quota_filled++;
                if ($opening->quota_filled >= $opening->quota_total) {
                    $opening->status = OpeningStatus::Filled;
                }
                $opening->save();
            }

            $placement = Placement::query()->create([
                'application_id' => $lockedApp->id,
                'semester_id' => $lockedApp->semester_id,
                'student_profile_id' => $lockedApp->student_profile_id,
                'company_id' => $lockedApp->company_id,
                'hr_contact_id' => $lockedApp->contact_id,
                'status' => PlacementStatus::Confirmed,
                'confirmed_by' => $admin->id,
                'confirmed_at' => now(),
            ]);

            ReportDuty::query()->create([
                'placement_id' => $placement->id,
            ]);

            $this->audit->record(
                eventType: 'placement.confirmed',
                subjectType: 'Placement',
                subjectId: $placement->id,
                after: [
                    'application_id' => $lockedApp->id,
                    'reference_no' => $lockedApp->reference_no,
                    'company_id' => $lockedApp->company_id,
                    'status' => PlacementStatus::Confirmed->value,
                ],
                actor: $admin,
            );

            return $placement;
        });
    }
}
