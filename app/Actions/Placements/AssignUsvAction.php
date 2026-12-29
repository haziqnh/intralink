<?php

declare(strict_types=1);

namespace App\Actions\Placements;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Placement;
use App\Models\User;
use InvalidArgumentException;

class AssignUsvAction
{
    public function execute(Placement $placement, User $usv, User $admin): Placement
    {
        if ($usv->is_external || $usv->status !== UserStatus::Active || ! $usv->hasRole(UserRole::UniversitySupervisor->value, 'web')) {
            throw new InvalidArgumentException('Selected user must be an active University Supervisor [USV].');
        }

        $nextStatus = $placement->status === PlacementStatus::Confirmed
            ? PlacementStatus::UsvAssigned
            : $placement->status;

        $placement->forceFill([
            'usv_user_id' => $usv->id,
            'usv_assigned_by' => $admin->id,
            'usv_assigned_at' => now(),
            'status' => $nextStatus,
        ])->save();

        return $placement->refresh();
    }
}
