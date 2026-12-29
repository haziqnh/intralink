<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\SystemSetting;
use App\Services\Audit\HashChainedAuditService;
use App\Services\Recommender\FitScoreCalculator;
use App\Services\Recommender\RecommendationCacheService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;

class SystemSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Cog6Tooth;

    protected static ?string $navigationLabel = 'Recommender Weights';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.admin.pages.system-settings-page';

    public int $programme = 25;

    public int $skills_exact = 20;

    public int $cgpa = 15;

    public int $semantic = 15;

    public int $alumni = 15;

    public int $location_mode = 10;

    public function mount(): void
    {
        $weights = SystemSetting::getValue('recommender.weights', config('intralink.defaults.recommender_weights'));
        $this->programme = (int) ($weights['programme'] ?? 25);
        $this->skills_exact = (int) ($weights['skills_exact'] ?? 20);
        $this->cgpa = (int) ($weights['cgpa'] ?? 15);
        $this->semantic = (int) ($weights['semantic'] ?? 15);
        $this->alumni = (int) ($weights['alumni'] ?? 15);
        $this->location_mode = (int) ($weights['location_mode'] ?? 10);
    }

    public function saveWeights(HashChainedAuditService $audit): void
    {
        $newWeights = [
            'programme' => (int) $this->programme,
            'skills_exact' => (int) $this->skills_exact,
            'cgpa' => (int) $this->cgpa,
            'semantic' => (int) $this->semantic,
            'alumni' => (int) $this->alumni,
            'location_mode' => (int) $this->location_mode,
        ];

        try {
            FitScoreCalculator::validateWeights($newWeights);
        } catch (Throwable $e) {
            Notification::make()->title('Invalid Weights')->body($e->getMessage())->danger()->send();

            return;
        }

        $old = SystemSetting::getValue('recommender.weights');
        SystemSetting::query()->updateOrCreate(
            ['setting_key' => 'recommender.weights'],
            [
                'setting_group' => 'recommender',
                'value' => $newWeights,
                'description' => 'Smart Internship Recommender Fit Score factor weights (must sum to 100).',
                'updated_by' => auth('web')->id(),
            ]
        );

        RecommendationCacheService::invalidateAll();

        $audit->record(
            eventType: 'settings.recommender_weights_updated',
            subjectType: 'SystemSetting',
            subjectId: null,
            before: is_array($old) ? $old : null,
            after: $newWeights,
            actor: auth('web')->user(),
        );

        Notification::make()->title('Recommender weights updated & cache cleared')->success()->send();
    }
}
