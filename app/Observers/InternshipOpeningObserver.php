<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\InternshipOpening;
use App\Services\Recommender\RecommendationCacheService;

class InternshipOpeningObserver
{
    public function created(InternshipOpening $opening): void
    {
        RecommendationCacheService::invalidateForCompany($opening->company_id);
    }

    public function updated(InternshipOpening $opening): void
    {
        RecommendationCacheService::invalidateForCompany($opening->company_id);
    }

    public function deleted(InternshipOpening $opening): void
    {
        RecommendationCacheService::invalidateForCompany($opening->company_id);
    }
}
