<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\AlumniPlacement;
use App\Services\Recommender\RecommendationCacheService;

class AlumniPlacementObserver
{
    public function created(AlumniPlacement $alumni): void
    {
        RecommendationCacheService::invalidateForCompany($alumni->company_id);
    }

    public function updated(AlumniPlacement $alumni): void
    {
        RecommendationCacheService::invalidateForCompany($alumni->company_id);
    }

    public function deleted(AlumniPlacement $alumni): void
    {
        RecommendationCacheService::invalidateForCompany($alumni->company_id);
    }
}
