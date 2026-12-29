<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\DocumentCategory;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function download(User $user, Document $document): bool
    {
        if (! $user->is_external && $user->hasRole(UserRole::IntraAdmin->value, 'web')) {
            return true;
        }

        if ($document->owner_user_id === $user->id) {
            return true;
        }

        $target = $document->documentable;

        if ($document->category === DocumentCategory::IndustrialReport) {
            return ! $user->is_external
                && $user->hasRole(UserRole::UniversitySupervisor->value, 'web')
                && $target instanceof \App\Models\Placement
                && $target->usv_user_id === $user->id;
        }

        if ($target instanceof \App\Models\Application) {
            return (new ApplicationPolicy())->view($user, $target);
        }

        if ($target instanceof \App\Models\Placement) {
            return (new PlacementPolicy())->view($user, $target);
        }

        if ($target instanceof \App\Models\ReportDuty) {
            return (new PlacementPolicy())->view($user, $target->placement);
        }

        if ($target instanceof \App\Models\LogbookEntry) {
            return (new LogbookEntryPolicy())->view($user, $target);
        }

        if ($target instanceof \App\Models\Appeal) {
            return (new AppealPolicy())->view($user, $target);
        }

        return false;
    }
}
