<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\SystemSetting;
use App\Services\Recommender\RecommendationCacheService;

class SystemSettingObserver
{
    public function saved(SystemSetting $setting): void
    {
        if ($setting->setting_key === 'recommender.weights') {
            RecommendationCacheService::invalidateAll();
        }
    }
}
