<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\StudentProfile;
use App\Services\Recommender\RecommendationCacheService;

class StudentProfileObserver
{
    public function updated(StudentProfile $student): void
    {
        RecommendationCacheService::invalidateForStudent($student->id);
    }

    public function deleted(StudentProfile $student): void
    {
        RecommendationCacheService::invalidateForStudent($student->id);
    }
}
