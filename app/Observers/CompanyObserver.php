<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Company;
use App\Services\Recommender\RecommendationCacheService;

class CompanyObserver
{
    public function updated(Company $company): void
    {
        RecommendationCacheService::invalidateForCompany($company->id);
    }

    public function deleted(Company $company): void
    {
        RecommendationCacheService::invalidateForCompany($company->id);
    }
}
